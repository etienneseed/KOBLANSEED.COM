<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the dashboard.
     */
    public function __invoke(Request $request): View
    {
        return view('dashboard', [
            'user' => $request->user(),
            'placeholderStats' => [
                ['label' => 'Active projects', 'value' => '12', 'icon' => 'bi-folder2-open', 'note' => '+2 this month'],
                ['label' => 'Open tasks', 'value' => '34', 'icon' => 'bi-check2-square', 'note' => '8 due this week'],
                ['label' => 'Team members', 'value' => '7', 'icon' => 'bi-people', 'note' => '1 pending invite'],
                ['label' => 'Storage used', 'value' => '2.4 GB', 'icon' => 'bi-hdd', 'note' => 'of 10 GB'],
            ],
        ]);
    }
}
