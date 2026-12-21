<x-filament-panels::page>
    <div class="bonus-terminal">
        <style>
            .bonus-terminal {
                --terminal-blue: #bcd5f0;
                --terminal-pink: #e83365;
                --terminal-red: #bd172e;
                --terminal-surface: #fff;
                --terminal-text: #242831;
                --terminal-muted: #565f6d;
                --terminal-line: #e6ecf3;
                --terminal-accent: var(--terminal-red);
                --terminal-tint: #fdf0f4;
                --terminal-tile: #f4f8fc;
                display: grid;
                gap: 1rem;
                width: min(100%, 28rem);
                min-width: 0;
                margin-inline: auto;
                color: var(--terminal-text);
            }

            .dark .bonus-terminal {
                --terminal-surface: #1d232b;
                --terminal-text: #f5f8fc;
                --terminal-muted: var(--terminal-blue);
                --terminal-line: #394858;
                --terminal-accent: #ffacc3;
                --terminal-tint: #47232f;
                --terminal-tile: #283542;
            }

            .bonus-terminal__search,
            .bonus-terminal__notice {
                display: grid;
                gap: 1rem;
                min-width: 0;
                padding: clamp(1rem, 5vw, 1.5rem);
                border: 1px solid var(--terminal-line);
                border-radius: 1.25rem;
                background: var(--terminal-surface);
                box-shadow: 0 8px 26px rgb(24 52 80 / 6%);
            }

            .bonus-terminal__heading {
                display: flex;
                align-items: center;
                gap: .75rem;
                min-width: 0;
            }

            .bonus-terminal__icon {
                display: grid;
                flex: 0 0 2.5rem;
                width: 2.5rem;
                height: 2.5rem;
                place-items: center;
                border-radius: .85rem;
                background: var(--terminal-tint);
                color: var(--terminal-accent);
            }

            .bonus-terminal__icon svg {
                width: 1.25rem;
                height: 1.25rem;
            }

            .bonus-terminal__title {
                margin: 0;
                font-size: 1.125rem;
                font-weight: 650;
                line-height: 1.3;
                overflow-wrap: anywhere;
            }

            .bonus-terminal__orders {
                flex: 0 0 auto;
                margin: 0;
                margin-inline-start: auto;
                text-align: end;
                color: var(--terminal-muted);
                font-size: .75rem;
                line-height: 1.25;
            }

            .bonus-terminal__orders strong {
                display: block;
                color: var(--terminal-text);
                font-size: 1rem;
                font-variant-numeric: tabular-nums;
            }

            .bonus-terminal__hint,
            .bonus-terminal__purchase {
                margin: 0;
                color: var(--terminal-muted);
                font-size: .875rem;
                line-height: 1.45;
            }

            .bonus-terminal .bonus-terminal__button.fi-btn {
                width: 100%;
                min-height: 2.75rem;
                justify-content: center;
                background-color: var(--terminal-red);
                color: #fff;
            }

            .bonus-terminal .bonus-terminal__button.fi-btn .fi-icon {
                color: inherit;
            }

            .bonus-terminal .bonus-terminal__button.fi-btn:hover {
                background-color: #a11025;
            }

            .bonus-terminal .bonus-terminal__button.fi-btn:focus-visible {
                outline: 2px solid var(--terminal-pink);
                outline-offset: 3px;
            }

            .bonus-terminal__card {
                min-width: 0;
                overflow: hidden;
                border: 1px solid var(--terminal-line);
                border-radius: 1.25rem;
                background: var(--terminal-surface);
                box-shadow: 0 8px 26px rgb(24 52 80 / 8%);
            }

            .bonus-terminal__balance {
                display: grid;
                gap: 1rem;
                min-width: 0;
                padding: clamp(1rem, 5vw, 1.5rem);
                border-top: 3px solid var(--terminal-pink);
            }

            .bonus-terminal__metrics {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(min(100%, 7.5rem), 1fr));
                gap: .625rem;
                margin: 0;
            }

            .bonus-terminal__metric {
                display: flex;
                min-width: 0;
                flex-direction: column;
                padding: .8rem;
                border: 1px solid var(--terminal-line);
                border-radius: .9rem;
                background: var(--terminal-tile);
            }

            .bonus-terminal__metric--spend {
                border-color: var(--terminal-blue);
                background: var(--terminal-blue);
                color: #21374f;
            }

            .bonus-terminal__metric dt {
                flex: 1;
                font-size: .8rem;
                line-height: 1.35;
            }

            .bonus-terminal__metric dd {
                margin: .35rem 0 0;
            }

            .bonus-terminal__number {
                display: block;
                font-size: clamp(1.45rem, 7vw, 2rem);
                font-weight: 750;
                line-height: 1.15;
                font-variant-numeric: tabular-nums;
                overflow-wrap: anywhere;
            }

            .bonus-terminal__unit {
                display: block;
                margin-top: .2rem;
                font-size: .75rem;
            }

            .bonus-terminal__summary {
                display: grid;
                gap: .35rem;
                border-top: 1px solid var(--terminal-line);
                padding: .9rem clamp(1rem, 5vw, 1.5rem);
            }

            .bonus-terminal__purchase strong {
                color: var(--terminal-text);
            }
        </style>

        <form wire:submit="checkBalance" class="bonus-terminal__search" aria-labelledby="bonus-terminal-search">
            <div class="bonus-terminal__heading">
                <span class="bonus-terminal__icon" aria-hidden="true">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                </span>
                <h2 class="bonus-terminal__title" id="bonus-terminal-search">Поиск покупателя</h2>
            </div>

            {{ $this->form }}

            <x-filament::button type="submit" icon="heroicon-o-arrow-right" icon-position="after" class="bonus-terminal__button">
                Проверить баланс
            </x-filament::button>
        </form>

        <div role="status" aria-live="polite">
            <p class="bonus-terminal__hint" wire:loading.block wire:target="checkBalance">Проверяем баланс…</p>

            <div wire:loading.remove wire:target="checkBalance">
                @if ($customerNotFound)
                    <div class="bonus-terminal__notice">
                        <div class="bonus-terminal__heading">
                            <span class="bonus-terminal__icon" aria-hidden="true">
                                <x-filament::icon icon="heroicon-o-user" />
                            </span>
                            <h2 class="bonus-terminal__title">Покупатель не найден</h2>
                        </div>
                        <p class="bonus-terminal__hint">Проверьте номер телефона и попробуйте ещё раз.</p>
                    </div>
                @elseif ($result)
                    <section class="bonus-terminal__card" aria-labelledby="bonus-terminal-customer">
                        <div class="bonus-terminal__balance">
                            <div class="bonus-terminal__heading">
                                <span class="bonus-terminal__icon" aria-hidden="true">
                                    <x-filament::icon icon="heroicon-o-user" />
                                </span>
                                <h2 class="bonus-terminal__title" id="bonus-terminal-customer">{{ $result['name'] }}</h2>
                                <p class="bonus-terminal__orders">
                                    Заказов
                                    <strong>{{ number_format($result['orders_count'], 0, ',', ' ') }}</strong>
                                </p>
                            </div>

                            <dl class="bonus-terminal__metrics">
                                <div class="bonus-terminal__metric">
                                    <dt>Бонусный баланс</dt>
                                    <dd>
                                        <strong class="bonus-terminal__number">{{ number_format($result['balance'], 0, ',', ' ') }}</strong>
                                        <span class="bonus-terminal__unit">баллов</span>
                                    </dd>
                                </div>
                                <div class="bonus-terminal__metric bonus-terminal__metric--spend">
                                    <dt>Доступно к списанию</dt>
                                    <dd>
                                        <strong class="bonus-terminal__number">{{ number_format($result['limit'], 0, ',', ' ') }}</strong>
                                        <span class="bonus-terminal__unit">баллов</span>
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div class="bonus-terminal__summary">
                            <p class="bonus-terminal__purchase">
                                Сумма покупки <strong>{{ number_format($result['purchase_kopecks'] / 100, 2, ',', ' ') }} ₽</strong>
                            </p>
                            <p class="bonus-terminal__hint">
                                @if ($result['enabled'])
                                    Точный лимит списания зависит от состава чека.
                                @else
                                    Бонусная система выключена.
                                @endif
                            </p>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
