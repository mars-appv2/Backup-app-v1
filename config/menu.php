<?php

return [
    [
        'group' => 'Dashboard',
        'icon' => 'heroicon-o-home',
        'items' => [
            [
                'name' => 'Dashboard',
                'route' => 'dashboard',
                'permission' => 'view dashboard',
                'icon' => 'heroicon-o-chart-bar',
            ]
        ]
    ],
    [
        'group' => 'Network',
        'icon' => 'heroicon-o-server',
        'items' => [
            [
                'name' => 'Mikrotik Devices',
                'route' => 'mikrotik.index',
                'permission' => 'manage mikrotik',
                'icon' => 'heroicon-o-cloud',
            ],
            [
                'name' => 'Traffic Monitor',
                'route' => 'traffic.index',
                'permission' => 'view traffic',
                'icon' => 'heroicon-o-chart-bar',
            ]
        ]
    ],
    [
        'group' => 'Users & Access',
        'icon' => 'heroicon-o-users',
        'items' => [
            [
                'name' => 'RADIUS Users',
                'route' => 'radius.users',
                'permission' => 'manage radius',
                'icon' => 'heroicon-o-user-group',
            ],
            [
                'name' => 'Active Sessions',
                'route' => 'radius.sessions',
                'permission' => 'view radius',
                'icon' => 'heroicon-o-status-online',
            ]
        ]
    ],
    [
        'group' => 'Billing & Payments',
        'icon' => 'heroicon-o-currency-dollar',
        'items' => [
            [
                'name' => 'Plans & Packages',
                'route' => 'billing.plans',
                'permission' => 'manage billing',
                'icon' => 'heroicon-o-template',
            ],
            [
                'name' => 'Invoices',
                'route' => 'billing.invoices',
                'permission' => 'manage billing',
                'icon' => 'heroicon-o-document-text',
            ],
            [
                'name' => 'Payment History',
                'route' => 'billing.payments',
                'permission' => 'view billing',
                'icon' => 'heroicon-o-credit-card',
            ]
        ]
    ],
    [
        'group' => 'Communications',
        'icon' => 'heroicon-o-chat-alt',
        'items' => [
            [
                'name' => 'Telegram Settings',
                'route' => 'settings.telegram',
                'permission' => 'manage telegram',
                'icon' => 'heroicon-o-paper-airplane',
            ],
            [
                'name' => 'WhatsApp Settings',
                'route' => 'settings.whatsapp',
                'permission' => 'manage whatsapp',
                'icon' => 'heroicon-o-phone',
            ]
        ]
    ],
    [
        'group' => 'Settings',
        'icon' => 'heroicon-o-cog',
        'items' => [
            [
                'name' => 'Company Profile',
                'route' => 'settings.company',
                'permission' => 'manage company',
                'icon' => 'heroicon-o-office-building',
            ],
            [
                'name' => 'License Management',
                'route' => 'settings.license',
                'permission' => 'manage license',
                'icon' => 'heroicon-o-key',
            ],
            [
                'name' => 'User Permissions',
                'route' => 'settings.permissions',
                'permission' => 'manage permissions',
                'icon' => 'heroicon-o-shield-check',
            ],
            [
                'name' => 'System Settings',
                'route' => 'settings.system',
                'permission' => 'manage settings',
                'icon' => 'heroicon-o-adjustments',
            ],
            [
                'name' => 'Payment Settings',
                'route' => 'settings.payment',
                'permission' => 'manage payment',
                'icon' => 'heroicon-o-cash',
            ]
        ]
    ],
    [
        'group' => 'Reports',
        'icon' => 'heroicon-o-document-report',
        'items' => [
            [
                'name' => 'Traffic Reports',
                'route' => 'reports.traffic',
                'permission' => 'view reports',
                'icon' => 'heroicon-o-trending-up',
            ],
            [
                'name' => 'Billing Reports',
                'route' => 'reports.billing',
                'permission' => 'view reports',
                'icon' => 'heroicon-o-document',
            ],
            [
                'name' => 'User Reports',
                'route' => 'reports.users',
                'permission' => 'view reports',
                'icon' => 'heroicon-o-user',
            ]
        ]
    ]
];