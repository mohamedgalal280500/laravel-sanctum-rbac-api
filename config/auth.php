<?php

use App\Models\User;

return [

    /*
    | The API authenticates with Sanctum tokens only, so this is the single guard.
    | Roles and permissions are stored under the same guard name.
    */
    'defaults' => [
        'guard' => 'sanctum',
    ],

    'guards' => [
        'sanctum' => [
            'driver' => 'sanctum',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => User::class,
        ],
    ],

];
