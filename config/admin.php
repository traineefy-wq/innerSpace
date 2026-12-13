<?php

/*
|--------------------------------------------------------------------------
| Admin console — permission catalogue and sidebar
|--------------------------------------------------------------------------
| Roles store a list of these keys. Add a key here before using it in a route.
| Super Admin implicitly holds every key, including ones added later.
*/

return [
    'permissions' => [
        'Overview' => [
            'dashboard.view' => 'View dashboard',
            'analytics.view' => 'View analytics',
        ],
        'People' => [
            'users.view' => 'View users',
            'users.manage' => 'Manage users',
            'sessions.view' => 'View sessions',
        ],
        'Money' => [
            'payments.view' => 'View payments',
            'payments.refund' => 'Issue refunds',
            'plans.manage' => 'Manage plans',
        ],
        'Website' => [
            'content.manage' => 'Manage content',
            'media.manage' => 'Manage banners, images and video',
            'seo.manage' => 'Manage SEO',
        ],
        'Safety' => [
            'safety.view' => 'View safety queue',
        ],
        'Access' => [
            'roles.manage' => 'Manage roles',
            'staff.manage' => 'Manage staff',
            'audit.view' => 'View audit log',
            'settings.manage' => 'Manage settings',
        ],
    ],

    // Sidebar. Order matters; items are filtered by the viewer's permissions.
    'nav' => [
        ['label' => 'Dashboard', 'path' => '/admin', 'icon' => 'layout-dashboard', 'permission' => 'dashboard.view', 'group' => 'Overview'],
        ['label' => 'Safety queue', 'path' => '/admin/safety', 'icon' => 'shield-alert', 'permission' => 'safety.view', 'group' => 'Records'],
        ['label' => 'Users', 'path' => '/admin/users', 'icon' => 'users', 'permission' => 'users.view', 'group' => 'Records'],
        ['label' => 'Sessions', 'path' => '/admin/sessions', 'icon' => 'message-circle', 'permission' => 'sessions.view', 'group' => 'Records'],
        ['label' => 'Payments', 'path' => '/admin/payments', 'icon' => 'credit-card', 'permission' => 'payments.view', 'group' => 'Records'],
        ['label' => 'Plans', 'path' => '/admin/plans', 'icon' => 'layers', 'permission' => 'plans.manage', 'group' => 'Catalog'],
        ['label' => 'Subscriptions', 'path' => '/admin/subscription-plans', 'icon' => 'tags', 'permission' => 'plans.manage', 'group' => 'Catalog'],
        ['label' => 'Media library', 'path' => '/admin/media', 'icon' => 'image', 'permission' => 'media.manage', 'group' => 'Website'],
        ['label' => 'Site sections', 'path' => '/admin/site-sections', 'icon' => 'panel-top', 'permission' => 'media.manage', 'group' => 'Website'],
        ['label' => 'Roles', 'path' => '/admin/roles', 'icon' => 'key', 'permission' => 'roles.manage', 'group' => 'Access'],
        ['label' => 'Staff', 'path' => '/admin/staff', 'icon' => 'user-round', 'permission' => 'staff.manage', 'group' => 'Access'],
        ['label' => 'Audit log', 'path' => '/admin/audit', 'icon' => 'scroll-text', 'permission' => 'audit.view', 'group' => 'Access'],
    ],
];
