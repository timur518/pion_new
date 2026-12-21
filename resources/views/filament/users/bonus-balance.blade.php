@include('filament.users.profile-styles')

<div class="user-profile-panel">
    <dl class="user-profile-metrics">
        <div class="user-profile-metric user-profile-metric--balance">
            <dt>Бонусный баланс</dt>
            <dd>{{ number_format($balance, 0, ',', ' ') }} Б</dd>
        </div>
        <div class="user-profile-metric">
            <dt>Доступно к списанию</dt>
            <dd>{{ number_format($available, 0, ',', ' ') }} Б</dd>
        </div>
        @if ($orderCount !== null)
            <div class="user-profile-metric">
                <dt>Заказов</dt>
                <dd>{{ number_format($orderCount, 0, ',', ' ') }}</dd>
            </div>
        @endif
    </dl>
</div>
