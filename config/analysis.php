<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ticker analysis / decision-support settings
    |--------------------------------------------------------------------------
    |
    | Central place for the tunables used by App\Services\Analysis. Nothing here
    | is hardcoded into the calculators - every threshold below can be adjusted
    | without touching logic, and every metric degrades gracefully until its
    | minimum number of observations is met.
    |
    */

    // Default number of most-recent trading observations analysed.
    'window_days' => 90,

    // Simple moving-average periods (in trading observations).
    'ma' => [
        'short' => 20,
        'long' => 50,
    ],

    // Trailing window (prior observations) used for the relative-volume median.
    'rvol_window' => 20,

    // Minimum observations required before a metric is considered meaningful.
    // Below these counts the UI shows "not enough history yet" rather than a
    // guessed value.
    'min_obs' => [
        'rvol' => 5,
        'ma_short' => 20,
        'ma_long' => 50,
        'volatility' => 10,
        'support_resistance' => 10,
        'trend' => 10,
        'posture_confidence' => 20,
    ],

    // Relative-volume classification boundaries (ratio vs trailing median).
    'rvol_bands' => [
        'below' => 0.7,       // < 0.7  => below average
        'above' => 1.5,       // 1.5 - 2.5 => above average
        'exceptional' => 2.5, // > 2.5  => exceptional
    ],
];
