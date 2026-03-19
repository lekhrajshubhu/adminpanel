<?php

return [
    'public_path' => 'admin-panel',
    'tenants_public_path' => 'tenants',
    'frontend_path' => 'resources',
    'auth' => [
        'user_model' => env('ADMINPANEL_USER_MODEL', \Systha\Core\Models\Admin::class),
        'jwt_secret' => env('ADMINPANEL_JWT_SECRET'),
        'jwt_ttl' => (int) env('ADMINPANEL_JWT_TTL', 120),
        'jwt_issuer' => env('ADMINPANEL_JWT_ISSUER', 'adminpanel'),
    ],
];
