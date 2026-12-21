@include('filament.users.profile-styles')

<div class="user-profile-panel">
    <dl class="user-profile-metrics">
        <div class="user-profile-metric user-profile-metric--balance">
            <dt>Бонусный баланс</dt>
            <dd>{{ number_format($balance, 0, ',', ' ') }} Б</dd>
        </div>
        <div class="user-profile-metric">
            <dt>Доступно к списанию</dt>
            <dd>{{ number_format($enabled ? $available : 0, 0, ',', ' ') }} Б</dd>
        </div>
        @if ($orderCount !== null)
            <div class="user-profile-metric">
                <dt>Заказов</dt>
                <dd>{{ number_format($orderCount, 0, ',', ' ') }}</dd>
            </div>
        @endif
    </dl>

    @if (! $enabled)
        <p class="user-profile-message">
            Бонусная система выключена.
            @if ($canEdit && \App\Filament\Pages\BonusSettings::canAccess())
                <a href="{{ \App\Filament\Pages\BonusSettings::getUrl() }}">Открыть настройки</a>
            @endif
        </p>
    @elseif (! $canEdit)
        <p class="user-profile-message">Для начисления и списания нужно право редактирования пользователя.</p>
    @endif
</div>
