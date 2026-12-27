<?php

// Sidebar sections. Items with a "can" key are only shown to users who pass that gate.
return [
    'sidebar' => [
        [
            'heading' => 'Main',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'bi-grid-1x2'],
                ['label' => 'Upload media', 'route' => 'media.create', 'icon' => 'bi-cloud-arrow-up'],
                ['label' => 'My media', 'route' => 'media.index', 'icon' => 'bi-collection', 'active' => ['media.index', 'media.edit']],
            ],
        ],
        [
            'heading' => 'Gallery',
            'items' => [
                ['label' => 'Photo gallery', 'route' => 'gallery.photos', 'icon' => 'bi-images'],
                ['label' => 'Video gallery', 'route' => 'gallery.videos', 'icon' => 'bi-camera-video'],
            ],
        ],
        [
            'heading' => 'Admin',
            'items' => [
                ['label' => 'Moderation', 'route' => 'moderation.index', 'icon' => 'bi-shield-check', 'can' => 'moderate-media'],
            ],
        ],
        [
            'heading' => 'Account',
            'items' => [
                ['label' => 'Change password', 'route' => 'password.edit', 'icon' => 'bi-shield-lock'],
            ],
        ],
    ],
];
