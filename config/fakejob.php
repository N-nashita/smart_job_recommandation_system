<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fake Job Detection API
    |--------------------------------------------------------------------------
    */

    'api_url' => env('FAKEJOB_API_URL', 'http://127.0.0.1:8002'),

    'api_key' => env('FAKEJOB_API_KEY', 'dev-key-change-me'),

    'timeout' => env('FAKEJOB_API_TIMEOUT', 5),

    /*
    |--------------------------------------------------------------------------
    | Risk thresholds (0-100)
    |--------------------------------------------------------------------------
    | These mirror the thresholds tuned in ml/train.py and stored in
    | ml/artifacts/metadata.json. Adjust here if you retrain.
    */
    'medium_threshold' => (int) env('FAKEJOB_MEDIUM_THRESHOLD', 40),
    'high_threshold'   => (int) env('FAKEJOB_HIGH_THRESHOLD', 70),

    /*
    |--------------------------------------------------------------------------
    | Auto-escalation: number of candidate reports to move a job to review
    */
    'report_threshold' => (int) env('FAKEJOB_REPORT_THRESHOLD', 3),

];
