<?php

namespace App\Modules\Trips\Controllers;

use App\Modules\Core\Controllers\Controller;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripOption;
use App\Modules\Trips\Services\TripCustomers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TripOptionController extends Controller
{
    private function manage(Request $r): void
    {
        abort_unless($r->user()->can('trips-manage-settings'), 403);
    }

    public function workspace(Request $r)
    {
        $this->manage($r);

        return view('trips.settings');
    }

    public function index(Request $r)
    {
        abort_unless($r->user()->can('trips-use') || $r->user()->can('trips-manage-settings'), 403);
        $v = $r->validate(['kind' => 'nullable|in:purpose,vehicle', 'include_inactive' => 'nullable|boolean']);
        $manage = $r->user()->can('trips-manage-settings');

        return ['data' => TripOption::query()->when($v['kind'] ?? null, fn ($q, $kind) => $q->where('kind', $kind))
            ->when(! $manage || ! ($v['include_inactive'] ?? false), fn ($q) => $q->where('is_active', true))->orderBy('sort_order')->orderBy('name')->get(),
            'can_select_customers' => app(TripCustomers::class)->allowed($r->user())];
    }

    private function validated(Request $r, ?TripOption $option = null): array
    {
        $kind = $option?->kind ?? $r->input('kind');
        $kind = is_string($kind) ? $kind : '';

        return $r->validate(['kind' => ['required', Rule::in(['purpose', 'vehicle']), function ($attr, $value, $fail) use ($option) {
            if ($option && $value !== $option->kind) {
                $fail('The option kind cannot be changed.');
            }
        }],
            'name' => ['required', 'string', 'max:100', Rule::unique('employee_trip_options', 'name')->where('kind', $kind)->ignore($option?->id)],
            'description' => 'nullable|string|max:255', 'is_active' => 'sometimes|boolean', 'sort_order' => 'sometimes|integer|min:0|max:9999']);
    }

    public function store(Request $r)
    {
        $this->manage($r);

        return response()->json(['data' => TripOption::create($this->validated($r))], 201);
    }

    public function update(Request $r, TripOption $option)
    {
        $this->manage($r);
        $option->update($this->validated($r, $option));

        return ['data' => $option];
    }

    public function destroy(Request $r, TripOption $option)
    {
        $this->manage($r);
        $option->delete();

        return response()->noContent();
    }

    public function restore(Request $r, int $option)
    {
        $this->manage($r);
        $option = TripOption::onlyTrashed()->findOrFail($option);
        $option->restore();

        return ['data' => $option];
    }

    public function archived(Request $r)
    {
        $this->manage($r);

        return ['data' => TripOption::onlyTrashed()->orderBy('name')->get()];
    }

    public function bulk(Request $r)
    {
        $this->manage($r);
        $v = $r->validate(['kind' => 'required|in:purpose,vehicle', 'action' => 'required|in:activate,deactivate,delete,restore,force-delete', 'ids' => 'required|array|min:1|max:500', 'ids.*' => 'required|integer|min:1|distinct']);
        if ($v['action'] === 'force-delete') {
            abort_unless($r->user()->can('trips-permanent-delete'), 403);
        }

        return DB::transaction(function () use ($v) {
            $rows = TripOption::withTrashed()->where('kind', $v['kind'])->whereIn('id', $v['ids'])->lockForUpdate()->get();
            if ($rows->count() !== count($v['ids'])) {
                throw ValidationException::withMessages(['ids' => 'Some entries no longer exist or belong to another catalog. Refresh and try again.']);
            }
            foreach ($rows as $row) {
                $archived = $row->trashed();
                if (in_array($v['action'], ['restore', 'force-delete'], true) && ! $archived) {
                    throw ValidationException::withMessages(['action' => 'Only deleted entries can be restored or permanently deleted.']);
                }
                if (in_array($v['action'], ['activate', 'deactivate', 'delete'], true) && $archived) {
                    throw ValidationException::withMessages(['action' => 'Restore deleted entries before changing them.']);
                }
            }
            if ($v['action'] === 'force-delete' && Trip::whereIn('purpose_id', $v['ids'])->orWhereIn('vehicle_type_id', $v['ids'])->exists()) {
                throw ValidationException::withMessages(['ids' => 'An entry is referenced by trip history. Keep it archived instead.']);
            }
            foreach ($rows as $row) {
                match ($v['action']) {
                    'activate' => $row->update(['is_active' => true]),
                    'deactivate' => $row->update(['is_active' => false]),
                    'delete' => $row->delete(),
                    'restore' => $row->restore(),
                    'force-delete' => $row->forceDelete(),
                };
            }

            return ['message' => 'Updated '.$rows->count().' entries.', 'affected' => $rows->count()];
        });
    }

    public function import(Request $r)
    {
        $this->manage($r);
        $v = $r->validate(['kind' => 'required|in:purpose,vehicle', 'rows' => 'required|array|min:1|max:500',
            'rows.*' => 'required|array:name,description,sort_order,is_active', 'rows.*.name' => 'required|string|max:100|distinct:ignore_case',
            'rows.*.description' => 'nullable|string|max:255', 'rows.*.sort_order' => 'required|integer|min:0|max:9999', 'rows.*.is_active' => 'required|boolean']);

        return DB::transaction(function () use ($v) {
            foreach ($v['rows'] as $index => $row) {
                if (TripOption::withTrashed()->where('kind', $v['kind'])->where('name', $row['name'])->exists()) {
                    throw ValidationException::withMessages(['rows.'.$index.'.name' => 'This name already exists, including archived entries. Import uses new names only.']);
                }
                TripOption::create($row + ['kind' => $v['kind']]);
            }

            return response()->json(['created' => count($v['rows']), 'message' => 'Imported '.count($v['rows']).' entries.'], 201);
        });
    }
}
