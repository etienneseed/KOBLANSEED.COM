<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $sessions = $this->activeSessionCount($user);

        return view('dashboard', [
            'user' => $user,
            'accountStats' => [
                [
                    'label' => 'Days as a member',
                    'value' => number_format((int) $user->created_at?->diffInDays(now())),
                    'icon' => 'bi-calendar-check',
                    'note' => 'Since '.($user->created_at?->format('M j, Y') ?? '—'),
                ],
                [
                    'label' => 'Active sessions',
                    'value' => $sessions === null ? '—' : (string) $sessions,
                    'icon' => 'bi-laptop',
                    'note' => $sessions === null ? 'Not tracked by this session driver' : 'Browsers signed in to your account',
                ],
                [
                    'label' => 'Email status',
                    'value' => $user->email_verified_at ? 'Verified' : 'Not verified',
                    'icon' => 'bi-envelope-check',
                    'note' => $user->email_verified_at ? 'Since '.$user->email_verified_at->format('M j, Y') : 'Email verification is not set up yet',
                ],
            ],
            'placeholderStats' => [
                ['label' => 'Active projects', 'value' => '12', 'icon' => 'bi-folder2-open', 'note' => '+2 this month'],
                ['label' => 'Open tasks', 'value' => '34', 'icon' => 'bi-check2-square', 'note' => '8 due this week'],
                ['label' => 'Team members', 'value' => '7', 'icon' => 'bi-people', 'note' => '1 pending invite'],
                ['label' => 'Storage used', 'value' => '2.4 GB', 'icon' => 'bi-hdd', 'note' => 'of 10 GB'],
            ],
        ]);
    }

    /**
     * Count the user's unexpired sessions; only the database session driver records them.
     */
    private function activeSessionCount(User $user): ?int
    {
        if (config('session.driver') !== 'database') {
            return null;
        }

        return DB::connection(config('session.connection'))
            ->table(config('session.table'))
            ->where('user_id', $user->getKey())
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
            ->count();
    }
}
