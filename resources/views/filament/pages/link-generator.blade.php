<x-filament-panels::page>

    <style>
        .lg-select {
            width: 100%;
            max-width: 400px;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            background: #fff;
            color: #111;
        }
        .dark .lg-select {
            background: #1f2937;
            border-color: #4b5563;
            color: #f3f4f6;
        }
        .lg-link-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: #f9fafb;
            border-radius: 8px;
            margin-bottom: 8px;
        }
        .dark .lg-link-row {
            background: #1f2937;
        }
        .lg-link-row-info {
            flex: 1;
            min-width: 0;
        }
        .lg-link-label {
            font-size: 14px;
            font-weight: 500;
            color: #111827;
            margin-bottom: 2px;
        }
        .dark .lg-link-label {
            color: #f9fafb;
        }
        .lg-link-url {
            font-size: 12px;
            color: #6b7280;
            word-break: break-all;
            font-family: monospace;
        }
        .dark .lg-link-url {
            color: #9ca3af;
        }
        .lg-link-url-primary {
            font-size: 14px;
            color: #d97706;
            word-break: break-all;
            font-family: monospace;
        }
        .dark .lg-link-url-primary {
            color: #fbbf24;
        }
        .lg-copy-btn {
            flex-shrink: 0;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 500;
            border-radius: 8px;
            background: #d97706;
            color: #fff;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
            white-space: nowrap;
        }
        .lg-copy-btn:hover {
            background: #b45309;
        }
        .lg-section-gap {
            margin-top: 16px;
        }
        .lg-utm-table {
            width: 100%;
            font-size: 13px;
            border-collapse: collapse;
            margin-top: 12px;
        }
        .lg-utm-table th,
        .lg-utm-table td {
            padding: 8px 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .dark .lg-utm-table th,
        .dark .lg-utm-table td {
            border-color: #374151;
        }
        .lg-utm-table th {
            font-weight: 600;
            background: #f3f4f6;
            color: #374151;
        }
        .dark .lg-utm-table th {
            background: #1f2937;
            color: #d1d5db;
        }
        .lg-utm-table td {
            color: #4b5563;
        }
        .dark .lg-utm-table td {
            color: #9ca3af;
        }
        .lg-utm-table code {
            background: #f3f4f6;
            padding: 2px 5px;
            border-radius: 4px;
            font-size: 12px;
        }
        .dark .lg-utm-table code {
            background: #374151;
            color: #fbbf24;
        }
        .lg-utm-desc {
            font-size: 14px;
            color: #4b5563;
            line-height: 1.7;
        }
        .dark .lg-utm-desc {
            color: #9ca3af;
        }
        .lg-utm-desc strong {
            color: #111827;
        }
        .dark .lg-utm-desc strong {
            color: #f9fafb;
        }
        .lg-utm-desc code {
            background: #f3f4f6;
            padding: 2px 5px;
            border-radius: 4px;
            font-size: 12px;
        }
        .dark .lg-utm-desc code {
            background: #374151;
            color: #fbbf24;
        }
        .lg-utm-desc ul {
            padding-left: 20px;
            margin: 8px 0;
        }
        .lg-utm-desc li {
            margin-bottom: 6px;
        }
        .lg-utm-desc h4 {
            font-size: 15px;
            font-weight: 600;
            color: #111827;
            margin: 16px 0 8px;
        }
        .dark .lg-utm-desc h4 {
            color: #f9fafb;
        }
        .lg-generators-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        @media (max-width: 768px) {
            .lg-generators-row {
                grid-template-columns: 1fr;
            }
            .lg-select {
                max-width: 100%;
            }
            .lg-link-row {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            .lg-copy-btn {
                align-self: flex-start;
            }
            .lg-link-url-primary {
                font-size: 12px;
            }
            .lg-link-url {
                font-size: 11px;
            }
            .lg-utm-table-wrap {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }
        .lg-generator-col {
            min-width: 0;
        }
        .lg-utm-table-wrap {
            overflow-x: auto;
        }
    </style>

    {{-- Выбор города (для super_admin) --}}
    @if($this->isSuperAdmin())
        <x-filament::section>
            <x-slot name="heading">Выберите город</x-slot>
            <select wire:model.live="selectedCityId" class="lg-select">
                @foreach($this->getCities() as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </x-filament::section>
    @endif

    {{-- Два генератора в строку --}}
    <div class="lg-generators-row">

        {{-- БЛОК 1: Быстрая генерация ссылки --}}
        <div class="lg-generator-col">
            <x-filament::section>
                <x-slot name="heading">⚡ Быстрая генерация ссылки</x-slot>
                <x-slot name="description">Выберите ресурс для города {{ $this->getSelectedCityName() }}</x-slot>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#6b7280; margin-bottom:6px;">Ресурс</label>
                    <select wire:model.live="selectedResource" class="lg-select">
                        <option value="">— Выберите ресурс —</option>
                        @foreach(\App\Filament\Pages\LinkGenerator::getResourcesConfig() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if($generatedLink)
                    <div class="lg-link-row lg-section-gap">
                        <div class="lg-link-row-info">
                            <div class="lg-link-url-primary">{{ $generatedLink }}</div>
                        </div>
                        <button
                            type="button"
                            onclick="navigator.clipboard.writeText(this.dataset.url).then(() => { this.textContent = '✓ Скопировано'; setTimeout(() => this.textContent = 'Копировать', 1500) })"
                            data-url="{{ $generatedLink }}"
                            class="lg-copy-btn"
                        >
                            Копировать
                        </button>
                    </div>
                @endif
            </x-filament::section>
        </div>

        {{-- БЛОК 1.5: Генерация ссылки для рекламного поста --}}
        <div class="lg-generator-col">
            <x-filament::section>
                <x-slot name="heading">📣 Ссылка для рекламного поста</x-slot>
                <x-slot name="description">Генерация ссылки с UTM для рекламных размещений</x-slot>

                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#6b7280; margin-bottom:6px;">Соцсеть</label>
                    <select wire:model.live="adSocialNetwork" class="lg-select">
                        <option value="">— Выберите соцсеть —</option>
                        @foreach(\App\Filament\Pages\LinkGenerator::getAdSocialNetworks() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-top: 12px;">
                    <label style="display:block; font-size:13px; font-weight:500; color:#6b7280; margin-bottom:6px;">Идентификатор поста</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="adPostId"
                        placeholder="например: kazan_skidki"
                        class="lg-select"
                    />
                </div>

                @if($adGeneratedLink)
                    <div class="lg-link-row lg-section-gap">
                        <div class="lg-link-row-info">
                            <div class="lg-link-url-primary">{{ $adGeneratedLink }}</div>
                        </div>
                        <button
                            type="button"
                            onclick="navigator.clipboard.writeText(this.dataset.url).then(() => { this.textContent = '✓ Скопировано'; setTimeout(() => this.textContent = 'Копировать', 1500) })"
                            data-url="{{ $adGeneratedLink }}"
                            class="lg-copy-btn"
                        >
                            Копировать
                        </button>
                    </div>
                @endif
            </x-filament::section>
        </div>

    </div>

    {{-- БЛОК 2: Готовые ссылки --}}
    <x-filament::section>
        <x-slot name="heading">🔗 Готовые ссылки для города {{ $this->getSelectedCityName() }}</x-slot>
        <x-slot name="description">Нажмите «Копировать» чтобы скопировать нужную ссылку</x-slot>

        @foreach(\App\Filament\Pages\LinkGenerator::getLinksConfig() as $link)
            @php $url = $this->buildUrl($link['params']); @endphp
            <div class="lg-link-row">
                <div class="lg-link-row-info">
                    <div class="lg-link-label">{{ $link['label'] }}</div>
                    <div class="lg-link-url">{{ $url }}</div>
                </div>
                <button
                    type="button"
                    onclick="navigator.clipboard.writeText(this.dataset.url).then(() => { this.textContent = '✓'; setTimeout(() => this.textContent = 'Копировать', 1500) })"
                    data-url="{{ $url }}"
                    class="lg-copy-btn"
                >
                    Копировать
                </button>
            </div>
        @endforeach
    </x-filament::section>

    {{-- БЛОК 3: Справка по UTM-меткам --}}
    <x-filament::section>
        <x-slot name="heading">📖 Справка по UTM-меткам</x-slot>
        <x-slot name="description">Какие бывают UTM-метки и для чего используются</x-slot>

        <div class="lg-utm-desc">
            <h4>Основные UTM-метки</h4>
            <ul>
                <li><strong>utm_source</strong> — Источник трафика (откуда пришёл пользователь). Пример: <code>yandex</code>, <code>telegram</code>, <code>instagram</code>, <code>google</code></li>
                <li><strong>utm_medium</strong> — Тип трафика (канал привлечения). Пример: <code>cpc</code> (реклама за клик), <code>social</code>, <code>messenger</code>, <code>referral</code>, <code>organic</code></li>
                <li><strong>utm_campaign</strong> — Название рекламной кампании. Пример: <code>post</code>, <code>profile</code>, <code>promo_june</code></li>
                <li><strong>utm_content</strong> — Содержание объявления (для A/B тестов). Пример: <code>{ad_id}</code></li>
                <li><strong>utm_term</strong> — Ключевое слово (для поисковой рекламы). Пример: <code>{keyword}</code></li>
            </ul>

            <p>Все ссылки используют только стандартные UTM-метки в соответствии с общепринятыми правилами разметки трафика.</p>
        </div>

        <div class="lg-utm-table-wrap">
            <table class="lg-utm-table">
                <thead>
                    <tr>
                        <th style="white-space: nowrap;">Ресурс</th>
                        <th>Метки</th>
                        <th style="min-width: 280px; white-space: nowrap;">Назначение</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td style="white-space: nowrap;">Instagram (переписка)</td><td><code>utm_source=instagram&amp;utm_medium=messenger&amp;utm_campaign=direct</code></td><td>Ссылка отправленная клиенту в директ</td></tr>
                    <tr><td style="white-space: nowrap;">Telegram (переписка)</td><td><code>utm_source=telegram&amp;utm_medium=messenger&amp;utm_campaign=direct</code></td><td>Ссылка отправленная клиенту в ЛС</td></tr>
                    <tr><td style="white-space: nowrap;">Max (переписка)</td><td><code>utm_source=max&amp;utm_medium=messenger&amp;utm_campaign=direct</code></td><td>Ссылка отправленная клиенту в ЛС</td></tr>
                    <tr><td style="white-space: nowrap;">VK (переписка)</td><td><code>utm_source=vk&amp;utm_medium=messenger&amp;utm_campaign=direct</code></td><td>Ссылка отправленная клиенту в ЛС</td></tr>
                    <tr><td style="white-space: nowrap;">Яндекс Карты</td><td><code>utm_source=yandex_maps&amp;utm_medium=referral&amp;utm_campaign=listing</code></td><td>Размещение в карточке организации</td></tr>
                    <tr><td style="white-space: nowrap;">Instagram (профиль)</td><td><code>utm_source=instagram&amp;utm_medium=social&amp;utm_campaign=profile</code></td><td>Ссылка в шапке профиля</td></tr>
                    <tr><td style="white-space: nowrap;">VK (профиль)</td><td><code>utm_source=vk&amp;utm_medium=social&amp;utm_campaign=profile</code></td><td>Ссылка в профиле группы</td></tr>
                    <tr><td style="white-space: nowrap;">Telegram (профиль)</td><td><code>utm_source=telegram&amp;utm_medium=social&amp;utm_campaign=profile</code></td><td>Ссылка в описании канала</td></tr>
                    <tr><td style="white-space: nowrap;">Telegram (пост)</td><td><code>utm_source=telegram&amp;utm_medium=social&amp;utm_campaign=post</code></td><td>Ссылка в посте канала</td></tr>
                    <tr><td style="white-space: nowrap;">Яндекс Директ</td><td><code>utm_source=yandex&amp;utm_medium=cpc&amp;utm_campaign=&#123;campaign&#125;&amp;utm_content=&#123;ad_id&#125;&amp;utm_term=&#123;keyword&#125;</code></td><td>Рекламная кампания в Яндекс Директ</td></tr>
                </tbody>
            </table>
        </div>
    </x-filament::section>

</x-filament-panels::page>
