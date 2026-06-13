<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Platform Cut
    |--------------------------------------------------------------------------
    |
    | The platform's percentage of every subscription. The remainder forms the
    | instructor pool. Stored as an integer percent and applied with floor() so
    | any rounding cent favours the instructors rather than the platform.
    |
    */

    'platform_cut_percent' => (int) env('PLATFORM_CUT_PERCENT', 30),

    /*
    |--------------------------------------------------------------------------
    | Reconciliation Threshold
    |--------------------------------------------------------------------------
    |
    | A payout left in "processing" longer than this is assumed to belong to a
    | crashed worker and is re-checked against the provider during reconcile.
    |
    */

    'stuck_processing_minutes' => (int) env('STUCK_PROCESSING_MINUTES', 15),

];
