@include('filament.users.profile-styles')

@php
    $initials = collect(preg_split('/\s+/u', trim($user->name), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="user-profile-panel user-profile-identity">
    <div class="user-profile-person">
        <span class="user-profile-avatar" aria-hidden="true">{{ $initials }}</span>
        <div>
            <h2 class="user-profile-name">{{ $user->name }}</h2>
            <p class="user-profile-caption">Пользователь № {{ $user->id }}</p>
        </div>
    </div>

    <dl class="user-profile-metrics">
        <div class="user-profile-metric">
            <dt>Заказов</dt>
            <dd>{{ number_format($user->orders_count, 0, ',', ' ') }}</dd>
        </div>
        <div class="user-profile-metric">
            <dt>Последний заказ</dt>
            <dd>{{ $user->orders_max_created_at ? \Illuminate\Support\Carbon::parse($user->orders_max_created_at)->format('d.m.Y') : '—' }}</dd>
        </div>
    </dl>
</div>
