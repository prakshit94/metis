<?php

namespace App\Modules\Trips\Controllers;

use App\Modules\Core\Controllers\Controller;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripOption;
use App\Modules\Trips\Models\TripPhoto;
use App\Modules\Trips\Models\TripVisit;
use App\Modules\Trips\Services\TripCustomers;
use App\Modules\Trips\Services\TripDistance;
use App\Modules\Trips\Services\TripReviewAccess;
use App\Modules\Trips\Services\TripMapConfiguration;
use App\Modules\Users\Models\User;
use App\Services\TeamContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TripController extends Controller
{
    private function permission(Request $r, string $ability = 'trips-use'): void
    {
        abort_unless($r->user()->can($ability), 403);
    }

    private function visible(Request $r)
    {
        $q = Trip::query();
        if (! $r->user()->can('trips-view-team')) {
            return $q->where(fn ($scope) => $scope->where('user_id', $r->user()->id)->orWhereHas('employee', fn ($employee) => $employee->where('manager_id', $r->user()->id)));
        }
        // Match existing employee LOB boundaries even when a scoped role has team-view access.
        $ids = $r->user()->getLobTeamUserIds();
        if (app(TeamContext::class)->teamId($r->user()) !== null) {
            $q->whereIn('user_id', array_unique(array_merge($ids ?? [], [$r->user()->id])));
        }

        return $q;
    }

    private function viewPermission(Request $r): void
    {
        abort_unless($r->user()->can('trips-use') || $r->user()->can('trips-review-direct-reports'), 403);
    }

    private function access(Request $r, Trip $trip, bool $write = false): void
    {
        $write ? $this->permission($r) : $this->viewPermission($r);
        abort_unless($this->visible($r)->whereKey($trip->id)->exists(), 404);
        if ($write) {
            abort_unless((int) $trip->user_id === (int) $r->user()->id, 403);
        }
    }

    public function workspace(Request $r)
    {
        $this->viewPermission($r);

        return response()->view('trips.index', ['tripMaps' => app(TripMapConfiguration::class)->browserConfig(), 'activeTripId' => Trip::where('user_id', $r->user()->id)->where('status', 'active')->value('id')])->header('Cache-Control', 'private, no-store');
    }

    public function active(Request $r)
    {
        $this->viewPermission($r);

        return response()->json(['data' => Trip::where('user_id', $r->user()->id)->where('status', 'active')->first(['id'])])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $r)
    {
        $this->viewPermission($r);
        $v = $r->validate(['status' => 'nullable|in:active,completed', 'approval_status' => 'nullable|in:draft,pending,approved,rejected', 'user_id' => 'nullable|integer', 'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'search' => 'nullable|string|max:100']);

        // Apply the register's date limits only to its web endpoint; mobile API queries retain their contract.
        if ($r->routeIs('web.trips.index')) {
            if (empty($v['from']) && empty($v['to'])) {
                $v['from'] = $v['to'] = now()->toDateString();
            }
            if (empty($v['from']) || empty($v['to']) || Carbon::parse($v['from'])->startOfDay()->diffInDays(Carbon::parse($v['to'])->startOfDay()) > 30) {
                throw ValidationException::withMessages(['to' => 'Select a date range of up to one month (31 days including both dates).']);
            }
        }

        $items = $this->visible($r)->with('employee:id,name,employee_id,manager_id', 'employee.manager:id,name,employee_id', 'visits', 'reviewer:id,name')->withCount(['logs', 'photos'])
            ->when($v['status'] ?? null, fn ($q, $x) => $q->where('status', $x))
            ->when($v['approval_status'] ?? null, fn ($q, $x) => $q->where('approval_status', $x))
            ->when($v['user_id'] ?? null, fn ($q, $x) => $q->where('user_id', $x))
            ->when($v['from'] ?? null, fn ($q, $x) => $q->whereDate('started_at', '>=', $x))
            ->when($v['to'] ?? null, fn ($q, $x) => $q->whereDate('started_at', '<=', $x))
            ->when($v['search'] ?? null, fn ($q, $x) => $q->where(function ($q) use ($x) {
                $term = '%'.$x.'%';
                $q->where('purpose', 'like', $term)->orWhere('vehicle_type_name', 'like', $term)->orWhere('vehicle_registration', 'like', $term)
                    ->orWhereHas('employee', fn ($e) => $e->where('name', 'like', $term)->orWhere('employee_id', 'like', $term))
                    ->orWhereHas('visits', fn ($v) => $v->where('customer_name', 'like', $term)->orWhere('business_name', 'like', $term));
            }))->orderByDesc('started_at')->orderByDesc('id')->paginate($r->routeIs('web.trips.index') && in_array((int) $r->input('limit'), [10, 15, 20, 25, 50], true) ? (int) $r->input('limit') : 30);
        $items->getCollection()->each(fn ($trip) => $trip->setAttribute('can_review', app(TripReviewAccess::class)->allowed($r->user(), $trip)));

        return $items;
    }

    public function customers(Request $r, TripCustomers $customers)
    {
        $this->permission($r);
        $v = $r->validate(['search' => 'nullable|string|max:100', 'type' => 'nullable|in:individual,business']);
        $items = $customers->query($r->user())->select('id', 'firstname', 'middlename', 'lastname', 'phone', 'company_name', 'party_code')
            ->when(($v['type'] ?? null) === 'business', fn ($q) => $q->whereNotNull('company_name')->where('company_name', '<>', ''))
            ->when(($v['type'] ?? null) === 'individual', fn ($q) => $q->where(fn ($x) => $x->whereNull('company_name')->orWhere('company_name', '')))
            ->when($v['search'] ?? null, fn ($q, $x) => $q->where(fn ($q) => $q->where('firstname', 'like', '%'.$x.'%')->orWhere('middlename', 'like', '%'.$x.'%')->orWhere('lastname', 'like', '%'.$x.'%')->orWhere('company_name', 'like', '%'.$x.'%')->orWhere('phone', 'like', '%'.$x.'%')->orWhereRaw("CONCAT_WS(' ', firstname, NULLIF(middlename, ''), lastname) LIKE ?", ['%'.$x.'%'])->orWhere('party_code', 'like', '%'.$x.'%')))
            ->orderBy('firstname')->orderBy('id')->paginate(25);

        return $items;
    }

    private function editable(Trip $trip): void
    {
        if (in_array($trip->approval_status, ['pending', 'approved'], true)) {
            throw ValidationException::withMessages(['trip' => 'Submitted or approved trip evidence is locked. Rejected trips can be updated and resubmitted.']);
        }
    }

    private function validateStart(Request $r): array
    {
        return $r->validate(['client_id' => 'required|uuid', 'started_at' => 'required|date|before_or_equal:now', 'start_odometer_km' => 'required|numeric|decimal:0,2|min:0|max:9999999999', 'photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240', 'purpose' => 'nullable|string|max:255', 'notes' => 'nullable|string|max:5000', 'purpose_id' => 'nullable|integer|min:1', 'vehicle_type_id' => 'nullable|integer|min:1', 'vehicle_registration' => 'nullable|string|max:30', 'customer_ids' => 'sometimes|array|max:100', 'customer_ids.*' => 'required|integer|min:1|distinct']);
    }

    public function store(Request $r)
    {
        $this->permission($r);
        $v = $this->validateStart($r);
        $v['started_at'] = Carbon::parse($v['started_at'])->setTimezone(config('app.timezone'))->startOfSecond();
        $storedPath = null;
        try {
            $trip = DB::transaction(function () use ($r, $v, &$storedPath) {
                User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
                if ($existing = Trip::where('user_id', $r->user()->id)->where('client_id', $v['client_id'])->first()) {
                    return $existing;
                }
                if (Trip::where('active_user_id', $r->user()->id)->exists()) {
                    throw ValidationException::withMessages(['trip' => 'End your current trip before starting another.']);
                }

                $fields = $v;
                foreach (['purpose_id' => 'purpose', 'vehicle_type_id' => 'vehicle'] as $field => $kind) {
                    if (! empty($fields[$field])) {
                        $option = TripOption::whereKey($fields[$field])->where('kind', $kind)->where('is_active', true)->lockForUpdate()->first();
                        if (! $option) {
                            throw ValidationException::withMessages([$field => 'Select an active '.$kind.'.']);
                        }
                        $fields[$kind === 'purpose' ? 'purpose' : 'vehicle_type_name'] = $option->name;
                    }
                }
                $customerIds = $fields['customer_ids'] ?? [];
                unset($fields['customer_ids'], $fields['photo']);
                $customers = collect();
                if ($customerIds) {
                    $customers = app(TripCustomers::class)->query($r->user())->whereIn('id', $customerIds)->get();
                    if ($customers->count() !== count($customerIds)) {
                        throw ValidationException::withMessages(['customer_ids' => 'One or more selected customers are unavailable or outside your access.']);
                    }
                }
                $trip = Trip::create($fields + ['user_id' => $r->user()->id, 'active_user_id' => $r->user()->id]);
                foreach ($customers as $customer) {
                    $trip->visits()->create(['party_id' => $customer->id, 'customer_name' => $customer->name ?: ($customer->company_name ?: 'Customer #'.$customer->id), 'business_name' => $customer->company_name]);
                }

                $storedPath = $r->file('photo')->store('employee-trips/'.$trip->id, 'local');
                abort_unless($storedPath, 500, 'Starting photo storage failed. Trip was not started.');
                $trip->photos()->create(['kind' => 'start', 'path' => $storedPath, 'uploaded_by' => $r->user()->id, 'odometer_km' => $trip->start_odometer_km, 'captured_at' => $trip->started_at]);

                return $trip->refresh()->load('visits', 'photos');
            });
        } catch (\Throwable $error) {
            if ($storedPath) Storage::disk('local')->delete($storedPath);
            throw $error;
        }

        return response()->json(['data' => $trip], 201);
    }

    public function end(Request $r, Trip $trip)
    {
        $this->access($r, $trip, true);
        $v = $r->validate(['ended_at' => 'required|date|before_or_equal:now', 'end_odometer_km' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999']);
        $v['ended_at'] = Carbon::parse($v['ended_at'])->setTimezone(config('app.timezone'))->startOfSecond();
        $trip = DB::transaction(function () use ($trip, $v) {
            $locked = Trip::whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'completed') {
                if (Carbon::parse($v['ended_at'])->equalTo($locked->ended_at) && (($v['end_odometer_km'] ?? null) === null ? $locked->end_odometer_km === null : ($locked->end_odometer_km !== null && (float) $v['end_odometer_km'] === (float) $locked->end_odometer_km))) {
                    return $locked;
                }
                throw ValidationException::withMessages(['trip' => 'This trip has already ended; its closing reading cannot be overwritten.']);
            }
            $end = Carbon::parse($v['ended_at']);
            if ($end->lt($locked->started_at) || $locked->logs()->where('recorded_at', '>', $end)->exists()) {
                throw ValidationException::withMessages(['ended_at' => 'End time must follow the start and all recorded logs.']);
            }
            if ($locked->start_odometer_km !== null && isset($v['end_odometer_km']) && $v['end_odometer_km'] < $locked->start_odometer_km) {
                throw ValidationException::withMessages(['end_odometer_km' => 'End reading must be at least the start reading.']);
            }
            $locked->update($v + ['status' => 'completed', 'active_user_id' => null]);

            return $locked;
        });

        return ['data' => $trip];
    }

    public function logs(Request $r, Trip $trip)
    {
        $this->access($r, $trip, true);
        $v = $r->validate([
            'logs' => 'required|array|min:1|max:500', 'logs.*' => 'required|array:client_id,recorded_at,latitude,longitude,accuracy_m,speed_mps,heading,altitude_m,battery_percent,is_charging,is_online,gps_enabled,is_mock_location,network_type,event,device_id,metadata', 'logs.*.client_id' => 'required|uuid|distinct', 'logs.*.recorded_at' => 'required|date|before_or_equal:now',
            'logs.*.latitude' => 'nullable|numeric|between:-90,90|required_with:logs.*.longitude', 'logs.*.longitude' => 'nullable|numeric|between:-180,180|required_with:logs.*.latitude',
            'logs.*.accuracy_m' => 'nullable|numeric|min:0|max:100000', 'logs.*.speed_mps' => 'nullable|numeric|between:0,1000',
            'logs.*.heading' => 'nullable|numeric|between:0,360', 'logs.*.altitude_m' => 'nullable|numeric|between:-12000,100000',
            'logs.*.battery_percent' => 'nullable|integer|between:0,100', 'logs.*.is_charging' => 'nullable|boolean', 'logs.*.is_online' => 'nullable|boolean',
            'logs.*.gps_enabled' => 'nullable|boolean', 'logs.*.is_mock_location' => 'nullable|boolean', 'logs.*.network_type' => 'nullable|in:wifi,cellular,ethernet,none,unknown',
            'logs.*.event' => 'required|in:location,battery,connectivity,gps,heartbeat,pause,resume', 'logs.*.device_id' => 'nullable|string|max:100',
            'logs.*.metadata' => 'nullable|array:app_version,os,location_permission', 'logs.*.metadata.*' => 'nullable|string|max:100',
        ]);
        $accepted = DB::transaction(function () use ($v, $trip) {
            $locked = Trip::whereKey($trip->id)->lockForUpdate()->firstOrFail();
            $this->editable($locked);
            $accepted = 0;
            foreach ($v['logs'] as $index => $log) {
                $at = Carbon::parse($log['recorded_at'])->setTimezone(config('app.timezone'))->startOfSecond();
                $log['recorded_at'] = $at;
                if ($at->lt($locked->started_at) || ($locked->ended_at && $at->gt($locked->ended_at))) {
                    throw ValidationException::withMessages(["logs.$index.recorded_at" => 'Log must fall within this trip.']);
                }
                if ($log['event'] === 'location' && (! isset($log['latitude'],$log['longitude']))) {
                    throw ValidationException::withMessages(["logs.$index.latitude" => 'Location events require coordinates.']);
                }
                // Immutable idempotent upload: do not overwrite an already accepted reading.
                $row = $locked->logs()->firstOrCreate(['client_id' => $log['client_id']], $log + ['received_at' => now()]);
                if ($row->wasRecentlyCreated) {
                    $accepted++;
                }
            }

            return $accepted;
        });

        return ['accepted' => $accepted, 'duplicates' => count($v['logs']) - $accepted];
    }

    public function show(Request $r, Trip $trip, TripDistance $distance)
    {
        $this->access($r, $trip);
        $trip->load('employee:id,name,employee_id,manager_id', 'employee.manager:id,name,employee_id', 'photos', 'visits', 'reviews.actor:id,name', 'reviewer:id,name');
        $trip->loadCount(['logs', 'photos']);
        $trip->setAttribute('can_review', app(TripReviewAccess::class)->allowed($r->user(), $trip));
        $summary = $distance->summarize($trip->logs()->orderBy('recorded_at')->orderBy('id')->cursor());
        $summary['odometer_distance_km'] = $trip->start_odometer_km !== null && $trip->end_odometer_km !== null ? round($trip->end_odometer_km - $trip->start_odometer_km, 2) : null;
        $summary['duration_seconds'] = $trip->started_at->diffInSeconds($trip->ended_at ?? now());
        $summary['last_log'] = $trip->logs()->orderByDesc('recorded_at')->orderByDesc('id')->first();

        return ['data' => $trip, 'summary' => $summary];
    }

    /** Authenticated, read-only map using the same stored browser key as the web workspace. */
    public function mobileMap(Request $r, Trip $trip, TripDistance $distance, TripMapConfiguration $maps)
    {
        $this->access($r, $trip);
        $summary = $distance->summarize($trip->logs()->orderBy('recorded_at')->orderBy('id')->cursor());

        return response()->view('trips.mobile-map', ['maps' => $maps->browserConfig(), 'summary' => $summary])
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function logIndex(Request $r, Trip $trip)
    {
        $this->access($r, $trip);

        return $trip->logs()->orderBy('recorded_at')->orderBy('id')->paginate(200);
    }

    public function photo(Request $r, Trip $trip)
    {
        $this->access($r, $trip, true);
        $v = $r->validate(['photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240', 'kind' => 'required|in:start,end,trip', 'odometer_km' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999', 'captured_at' => 'nullable|date|before_or_equal:now', 'caption' => 'nullable|string|max:255']);
        if (! empty($v['captured_at'])) {
            $v['captured_at'] = Carbon::parse($v['captured_at'])->setTimezone(config('app.timezone'));
        }
        $path = $r->file('photo')->store('employee-trips/'.$trip->id, 'local');
        abort_unless($path, 500, 'Photo storage failed.');
        try {
            $photo = DB::transaction(function () use ($trip, $v, $path, $r) {
                $locked = Trip::whereKey($trip->id)->lockForUpdate()->firstOrFail();
                $this->editable($locked);

                return $locked->photos()->create(collect($v)->except('photo')->all() + ['path' => $path, 'uploaded_by' => $r->user()->id]);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return response()->json(['data' => $photo], 201);
    }

    public function visit(Request $r, Trip $trip, TripVisit $visit)
    {
        $this->access($r, $trip, true);
        abort_unless((int) $visit->trip_id === (int) $trip->id, 404);
        $v = $r->validate(['status' => 'required|in:planned,visited,skipped', 'notes' => 'nullable|string|max:3000']);

        return DB::transaction(function () use ($trip, $visit, $v) {
            $locked = Trip::whereKey($trip->id)->lockForUpdate()->firstOrFail();
            $this->editable($locked);
            $visit->refresh();
            $visit->update($v + ['visited_at' => $v['status'] === 'visited' ? ($visit->visited_at ?? now()) : null]);

            return ['data' => $visit];
        });
    }

    public function submit(Request $r, Trip $trip)
    {
        $this->access($r, $trip, true);
        $v = $r->validate(['note' => 'nullable|string|max:3000']);

        return DB::transaction(function () use ($trip, $r, $v) {
            $locked = Trip::whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if ($locked->approval_status === 'pending') {
                return ['data' => $locked];
            }
            if ($locked->status !== 'completed' || ! in_array($locked->approval_status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages(['trip' => 'Only a completed draft or rejected trip can be submitted.']);
            }
            $locked->update(['approval_version' => $locked->approval_version + 1, 'approval_status' => 'pending', 'submitted_at' => now(), 'reviewed_at' => null, 'reviewed_by' => null, 'review_note' => null]);
            $locked->reviews()->create(['actor_id' => $r->user()->id, 'action' => 'submitted', 'note' => $v['note'] ?? null, 'created_at' => now()]);

            return ['data' => $locked];
        });
    }

    public function review(Request $r, Trip $trip)
    {
        $this->access($r, $trip);
        abort_unless(app(TripReviewAccess::class)->allowed($r->user(), $trip), 403, 'You can only review authorized trips or your direct reports.');
        $v = $r->validate(['approval_version' => 'required|integer|min:1', 'decision' => 'required|in:approved,rejected', 'note' => 'required_if:decision,rejected|nullable|string|max:3000']);

        return DB::transaction(function () use ($trip, $r, $v) {
            $locked = Trip::whereKey($trip->id)->lockForUpdate()->firstOrFail();
            abort_unless(app(TripReviewAccess::class)->allowed($r->user(), $locked), 403);
            if ($locked->status !== 'completed' || $locked->approval_status !== 'pending' || (int) $v['approval_version'] !== (int) $locked->approval_version) {
                throw ValidationException::withMessages(['trip' => 'This trip is no longer awaiting review. Refresh the table.']);
            }
            $locked->update(['approval_status' => $v['decision'], 'reviewed_at' => now(), 'reviewed_by' => $r->user()->id, 'review_note' => $v['note'] ?? null]);
            $locked->reviews()->create(['actor_id' => $r->user()->id, 'action' => $v['decision'], 'note' => $v['note'] ?? null, 'created_at' => now()]);

            return ['data' => $locked];
        });
    }

    public function download(Request $r, Trip $trip, TripPhoto $photo)
    {
        $this->access($r, $trip);
        abort_unless((int) $photo->trip_id === (int) $trip->id, 404);
        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
