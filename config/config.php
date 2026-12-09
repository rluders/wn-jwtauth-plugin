<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Account activation URL
    |--------------------------------------------------------------------------
    |
    | URL sent in the account activation email. The {code} placeholder is
    | replaced with the activation code. When set, it overrides the value
    | configured in the backend (Settings > Users > JWTAuth), so each
    | installation can define it in its .env file. Leave it empty (null) to
    | use the backend setting.
    |
    */

    'activation_url' => env('JWTAUTH_ACTIVATION_URL'),

    /*
    |--------------------------------------------------------------------------
    | Password reset URL
    |--------------------------------------------------------------------------
    |
    | URL sent in the password reset email. The {code} placeholder is
    | replaced with the reset code. When set, it overrides the value
    | configured in the backend. Leave it empty (null) to use the backend
    | setting.
    |
    */

    'reset_password_url' => env('JWTAUTH_RESET_PASSWORD_URL'),

];
