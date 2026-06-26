<?php

return [
    // Primary Filament path
    'path' => env('FILAMENT_PATH', 'admin'),

    // Home URL shown in Filament when requested explicitly.
    // Setting to admin login makes the landing url point to the login page.
    'home_url' => env('FILAMENT_HOME_URL', '/admin/login'),

    // Panels configuration placeholder — you can register multiple panels here.
    'panels' => [
        'admin' => [
            'path' => env('FILAMENT_ADMIN_PATH', 'admin'),
            'home_url' => env('FILAMENT_ADMIN_HOME_URL', '/admin/login'),
            // If you later want Filament to use custom named routes for auth,
            // you can document them here for reference.
            'auth' => [
                'login_route_name' => 'admin.login',
                'login_action_route_name' => 'admin.login.store',
                'logout_route_name' => 'admin.logout',
            ],
        ],
    ],
];
