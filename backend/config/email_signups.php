<?php

return [
    /*
    | Public e-mail forms (App\Rules\RealEmailAddress, M6-S15): ask DNS whether the domain of the address
    | receives mail. The reserved / throw-away domain lists always apply. Off in the test suite.
    */
    'check_dns' => (bool) env('EMAIL_SIGNUPS_CHECK_DNS', true),
];
