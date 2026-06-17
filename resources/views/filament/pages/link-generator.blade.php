<x-filament-panels::page>

    {{-- Выбор города (для super_admin) --}}
    @if($this->isSuperAdmin())
        <x-filament::section>
            <x-slot name="heading">Выберите город</x-slot>
            <div class="max-w-md">
                <select wire:model.live="selectedCityId" class="fi-select-input w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    @foreach($this->getCities() as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        </x-filament::section>
    @endif

    {{-- БЛОК 1: Быстрая генерация ссылки --}}
    <x-filament::section>
        <x-slot name="heading">⚡ Быстрая генерация ссылки</x-slot>
        <x-slot name="description">Выберите ресурс и скопируйте готовую ссылку для города {{ $this->getSelectedCityName() }}</x-slot>

        <div class="space-y-4">
            <div class="max-w-md">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ресурс</label>
                <select wire:model.live="selectedResource" class="fi-select-input w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    <option value="">— Выберите ресурс —</option>
                    @foreach(\App\Filament\Pages\LinkGenerator::getResourcesConfig() as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            @if($generatedLink)
                <div class="flex items-center gap-2 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <code class="flex-1 text-sm text-primary-600 dark:text-primary-400 break-all">{{ $generatedLink }}</code>
                    <button
                        type="button"
                        onclick="navigator.clipboard.writeText('{{ $generatedLink }}').then(() => { this.textContent = '✓ Скопировано'; setTimeout(() => this.textContent = 'Копировать', 1500) })"
                        class="shrink-0 px-3 py-1.5 text-xs font-medium rounded-lg bg-primary-500 text-white hover:bg-primary-600 transition"
                    >
                        Копировать
                    </button>
                </div>
            @endif
        </div>
    </x-filament::section>

    {{-- БЛОК 2: Готовые ссылки --}}
    <x-filament::section>
        <x-slot name="heading">🔗 Готовые ссылки для города {{ $this->getSelectedCityName() }}</x-slot>
        <x-slot name="description">Нажмите «Копировать» чтобы скопировать нужную ссылку</x-slot>

        <div class="space-y-3">
            @foreach(\App\Filament\Pages\LinkGenerator::getLinksConfig() as $link)
                @php $url = $this->buildUrl($link['params']); @endphp
                <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $link['label'] }}</div>
                        <code class="text-xs text-gray-500 dark:text-gray-400 break-all">{{ $url }}</code>
                    </div>
                    <button
                        type="button"
                        onclick="navigator.clipboard.writeText('{{ $url }}').then(() => { this.textContent = '✓'; setTimeout(() => this.textContent = 'Копировать', 1500) })"
                        class="shrink-0 px-3 py-1.5 text-xs font-medium rounded-lg bg-primary-500 text-white hover:bg-primary-600 transition"
                    >
                        Копировать
                    </button>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    {{-- БЛОК 3: Справка по UTM-меткам --}}
    <x-filament::section collapsible collapsed>
        <x-slot name="heading">📖 Справка по UTM-меткам</x-slot>
        <x-slot name="description">Какие бывают UTM-метки и для чего используются</x-slot>

        <div class="space-y-6">
            {{-- Описание меток --}}
            <div class="prose dark:prose-invert max-w-none text-sm">
                <h4>Основные UTM-метки</h4>
                <ul>
                    <li><strong>utm_source</strong> — Источник трафика (откуда пришёл пользователь). Пример: <code>yandex</code>, <code>tg</code>, <code>google</code></li>
                    <li><strong>utm_medium</strong> — Тип трафика (канал привлечения). Пример: <code>cpc</code> (реклама за клик), <code>organic</code>, <code>social</code></li>
                    <li><strong>utm_campaign</strong> — Название рекламной кампании. Пример: <code>post</code>, <code>promo_june</code></li>
                    <li><strong>utm_content</strong> — Содержание объявления (для A/B тестов). Пример: <code>{ad_id}</code></li>
                    <li><strong>utm_term</strong> — Ключевое слово (для поисковой рекламы). Пример: <code>{keyword}</code></li>
                </ul>

                <h4>Параметр <code>from</code></h4>
                <p>Упрощённая метка источника для органического трафика из соцсетей и карт. Не является UTM-меткой, но используется для аналитики внутри сайта.</p>
            </div>

            {{-- Таблица ресурс / метки --}}
            <div>
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">Таблица: Ресурс → Метки</h4>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm border border-gray-200 dark:border-gray-700 rounded-lg">
                        <thead class="bg-gray-100 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-2 text-left font-medium text-gray-700 dark:text-gray-300">Ресурс</th>
                                <th class="px-4 py-2 text-left font-medium text-gray-700 dark:text-gray-300">Метки</th>
                                <th class="px-4 py-2 text-left font-medium text-gray-700 dark:text-gray-300">Назначение</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr><td class="px-4 py-2">Instagram (переписка)</td><td class="px-4 py-2"><code>from=igdm</code></td><td class="px-4 py-2">Ссылка отправленная клиенту в директ</td></tr>
                            <tr><td class="px-4 py-2">Telegram (переписка)</td><td class="px-4 py-2"><code>from=tgdm</code></td><td class="px-4 py-2">Ссылка отправленная клиенту в ЛС</td></tr>
                            <tr><td class="px-4 py-2">Max (переписка)</td><td class="px-4 py-2"><code>from=maxdm</code></td><td class="px-4 py-2">Ссылка отправленная клиенту в ЛС</td></tr>
                            <tr><td class="px-4 py-2">Яндекс Карты</td><td class="px-4 py-2"><code>from=yamaps</code></td><td class="px-4 py-2">Размещение в карточке организации</td></tr>
                            <tr><td class="px-4 py-2">Instagram (профиль)</td><td class="px-4 py-2"><code>from=ig</code></td><td class="px-4 py-2">Ссылка в шапке профиля</td></tr>
                            <tr><td class="px-4 py-2">VK (профиль)</td><td class="px-4 py-2"><code>from=vk</code></td><td class="px-4 py-2">Ссылка в профиле группы</td></tr>
                            <tr><td class="px-4 py-2">Telegram (профиль)</td><td class="px-4 py-2"><code>from=tg</code></td><td class="px-4 py-2">Ссылка в описании канала</td></tr>
                            <tr><td class="px-4 py-2">Telegram (пост)</td><td class="px-4 py-2"><code>utm_source=tg&utm_campaign=post</code></td><td class="px-4 py-2">Ссылка в посте канала</td></tr>
                            <tr><td class="px-4 py-2">Яндекс Директ</td><td class="px-4 py-2"><code>utm_source=yandex&utm_medium=cpc&utm_campaign={campaign}&utm_content={ad_id}&utm_term={keyword}</code></td><td class="px-4 py-2">Рекламная кампания в Яндекс Директ</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </x-filament::section>

</x-filament-panels::page>
