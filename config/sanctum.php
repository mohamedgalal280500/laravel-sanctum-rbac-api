<?php

return [

    /*
    | No cookie-based sessions: every request must carry a bearer token.
    */
    'stateful' => [],

    'guard' => [],

    'routes' => false,

    /*
    | Tokens carry their own expiry date, so there is no global one.
    */
    'expiration' => null,

];
