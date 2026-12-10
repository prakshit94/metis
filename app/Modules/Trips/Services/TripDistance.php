<?php

namespace App\Modules\Trips\Services;

class TripDistance
{
    public static function meters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;

        return 6371000 * 2 * asin(sqrt(min(1, max(0, $a))));
    }

    public function summarize(iterable $logs): array
    {
        $last = null;
        $distance = 0;
        $segments = [];
        $segment = [];
        $rejected = 0;
        $gaps = 0;
        foreach ($logs as $log) {
            if (in_array($log->event, ['pause', 'resume'], true) || $log->gps_enabled === false) {
                if ($segment) {
                    $segments[] = $segment;
                }
                $segment = [];
                $last = null;
                $gaps++;

                continue;
            }
            // Battery/connectivity events must not interrupt a valid GPS path.
            if ($log->latitude === null && $log->longitude === null && $log->event !== 'location') {
                continue;
            }
            $valid = $log->latitude !== null && $log->longitude !== null && ! $log->is_mock_location && $log->accuracy_m !== null && $log->accuracy_m <= config('trips.max_accuracy_m', 100);
            if (! $valid) {
                if ($segment) {
                    $segments[] = $segment;
                } $segment = [];
                $last = null;
                $rejected++;

                continue;
            }
            if ($last) {
                $seconds = $log->recorded_at->timestamp - $last->recorded_at->timestamp;
                $meters = self::meters($last->latitude, $last->longitude, $log->latitude, $log->longitude);
                if ($seconds <= 0 || $seconds > config('trips.gap_seconds', 600) || $meters / max(1, $seconds) * 3.6 > config('trips.max_speed_kmh', 200)) {
                    if ($segment) {
                        $segments[] = $segment;
                    } $segment = [];
                    $gaps++;
                } else {
                    $distance += $meters;
                }
            }
            $segment[] = ['lat' => $log->latitude, 'lng' => $log->longitude, 'at' => $log->recorded_at->toIso8601String()];
            $last = $log;
        }
        if ($segment) {
            $segments[] = $segment;
        }

        return ['gps_distance_km' => round($distance / 1000, 3), 'segments' => $segments, 'excluded_logs' => $rejected, 'route_gaps' => $gaps];
    }
}
