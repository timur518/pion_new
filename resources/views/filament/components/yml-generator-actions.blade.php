<div class="space-y-4">
    <div class="flex items-start gap-4 p-4 bg-blue-50 dark:bg-blue-950 border border-blue-200 dark:border-blue-800 rounded-lg">
        <div class="flex-shrink-0">
            <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        </div>
        <div class="flex-1">
            <h4 class="text-sm font-medium text-blue-900 dark:text-blue-100 mb-1">
                О генераторе YML
            </h4>
            <p class="text-sm text-blue-800 dark:text-blue-200">
                Генератор создает XML-файлы в формате YML для каждого активного города. 
                Эти файлы используются для размещения товаров в Яндекс.Маркете и настройки товарных кампаний в Яндекс.Директе.
            </p>
        </div>
    </div>

    <div>
        <x-filament::button
            wire:click="generateYml"
            color="success"
            size="lg"
            icon="heroicon-o-arrow-path"
        >
            Сгенерировать YML-файлы
        </x-filament::button>
        
        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
            Генерация может занять несколько секунд в зависимости от количества товаров
        </p>
    </div>
</div>

