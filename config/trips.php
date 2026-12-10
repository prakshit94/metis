<?php

return [
    'google_maps_key' => env('TRIPS_GOOGLE_MAPS_KEY', ''),
    'google_map_id' => env('TRIPS_GOOGLE_MAP_ID') ?: 'DEMO_MAP_ID',
    'max_accuracy_m' => 100,
    'max_speed_kmh' => 200,
    'gap_seconds' => 600,
];
