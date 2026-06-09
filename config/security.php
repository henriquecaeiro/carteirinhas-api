<?php

return [
    'csp' => [
        'frame_ancestors' => env('CSP_FRAME_ANCESTORS', "'self'"),
    ],
];
