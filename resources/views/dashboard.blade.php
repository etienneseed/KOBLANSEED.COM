<x-layouts.app title="Dashboard" subtitle="Here is an overview of your account.">
    <section class="welcome-banner mb-4">
        <div>
            <h2 class="h4 mb-1">Welcome back, {{ $user->name }}!</h2>
            <p class="mb-0">You are signed in as {{ $user->email }}.</p>
        </div>
        <i class="bi bi-stars welcome-icon d-none d-md-block" aria-hidden="true"></i>
    </section>

    <section class="mb-4" aria-labelledby="accountSummaryHeading">
        <h2 class="h6 text-uppercase text-muted fw-semibold mb-3" id="accountSummaryHeading">Your account</h2>
        <div class="row g-3">
            @foreach ($accountStats as $stat)
                <div class="col-12 col-sm-6 col-xl-4">
                    <x-stat-card :label="$stat['label']" :value="$stat['value']" :icon="$stat['icon']" :note="$stat['note']" />
                </div>
            @endforeach
        </div>
    </section>

    <section class="mb-4" aria-labelledby="placeholderStatsHeading">
        <h2 class="h6 text-uppercase text-muted fw-semibold mb-3" id="placeholderStatsHeading">Coming soon</h2>
        <x-alert variant="warning" :dismissible="false" class="mb-3">
            The statistics below are <strong>placeholders</strong> for layout purposes only and do not reflect real data.
        </x-alert>
        <div class="row g-3">
            @foreach ($placeholderStats as $stat)
                <div class="col-12 col-sm-6 col-xl-3">
                    <x-stat-card :label="$stat['label']" :value="$stat['value']" :icon="$stat['icon']" :note="$stat['note']"
                                 placeholder />
                </div>
            @endforeach
        </div>
    </section>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <div class="card h-100">
                <div class="card-header">Recent activity</div>
                <div class="card-body empty-state">
                    <i class="bi bi-inbox" aria-hidden="true"></i>
                    <p class="mb-0">No activity yet. Content will appear here as features are added.</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card h-100">
                <div class="card-header">Profile</div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="avatar avatar-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $user->name }}</div>
                            <div class="small text-muted text-truncate">{{ $user->email }}</div>
                        </div>
                    </div>
                    <dl class="profile-list mb-3">
                        <dt>Member since</dt>
                        <dd>{{ $user->created_at?->format('M j, Y') ?? '—' }}</dd>
                        <dt>Email status</dt>
                        <dd>
                            @if ($user->email_verified_at)
                                <span class="badge bg-success-subtle text-success-emphasis">Verified</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary-emphasis">Not verified</span>
                            @endif
                        </dd>
                    </dl>
                    <a href="{{ route('password.edit') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Change password
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
