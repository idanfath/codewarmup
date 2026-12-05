<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo data (php artisan demo:seed)
    |--------------------------------------------------------------------------
    |
    | Passwords for the two judge accounts. Locally an empty value means
    | "password"; anywhere else a random one is made and printed once by
    | demo:seed. Other demo accounts get a password nobody knows outside
    | local. Judges keep tester mode (no limits) until jury_tester_until.
    |
    */

    'jury_password' => env('DEMO_JURY_PASSWORD'),
    'jury_admin_password' => env('DEMO_JURY_ADMIN_PASSWORD'),
    'jury_tester_until' => env('DEMO_JURY_TESTER_UNTIL'),

];
