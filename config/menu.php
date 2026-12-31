<?php

$prefix = 'nawasara-wifi';

return [
    [
        'label' => 'WiFi Publik',
        'icon' => 'lucide-wifi',
        'group' => 'Layanan',
        'url' => '',
        'permission' => 'wifi.point.view',
        'submenu' => [
            [
                'label' => 'Titik WiFi',
                'icon' => 'lucide-router',
                'url' => url($prefix.'/points'),
                'permission' => 'wifi.point.view',
                'navigate' => true,
            ],
            [
                'label' => 'Sesi Login',
                'icon' => 'lucide-log-in',
                'url' => url($prefix.'/sessions'),
                'permission' => 'wifi.session.view',
                'navigate' => true,
            ],
        ],
    ],
];
