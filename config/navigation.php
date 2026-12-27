<?php

/*
|--------------------------------------------------------------------------
| Sidebar navigation
|--------------------------------------------------------------------------
|
| Each section has a heading and a list of links. Add a link by adding an
| item with a label, a named route and a Bootstrap Icons class. "active" is
| an optional route pattern (e.g. "reports.*") used to highlight the link;
| it defaults to the route name. Log out is always shown below the menu.
|
*/

return [

    'sidebar' => [
        [
            'heading' => 'Main',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'bi-grid-1x2'],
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
