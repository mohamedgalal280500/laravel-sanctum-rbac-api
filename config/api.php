<?php

return [

    /*
    | Requests per minute for one user, or for one IP address when signed out.
    */
    'rate_limit' => (int) env('API_RATE_LIMIT', 60),

    /*
    | Password attempts per minute, for one account from one IP address.
    */
    'login_rate_limit' => (int) env('API_LOGIN_RATE_LIMIT', 5),

    /*
    | How many days a token stays valid unless it is created with its own lifetime.
    */
    'token_days' => (int) env('API_TOKEN_DAYS', 30),

];
