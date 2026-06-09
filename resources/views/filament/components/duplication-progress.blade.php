<div
    x-data="{
        polling: false,
        progress: null,
        startPolling() {
            this.polling = true;
            this.poll();
        },
        async poll() {
            if (!this.polling) return;

            try {
                const result = await $wire.getDuplicationProgress();
                this.progress = result;

                if (result && (result.status === 'completed' || result.status === 'failed')) {
                    this.polling = false;
                    return;
                }
            } catch (e) {
                console.error('Polling error:', e);
            }

            setTimeout(() => this.poll(), 2000);
        },
        get percentage() {
            if (!this.progress || !this.progress.total) return 0;
            return Math.round(((this.progress.copied + this.progress.skipped) / this.progress.total) * 100);
        },
        dismiss() {
            $wire.clearDuplicationProgress();
            this.progress = null;
            this.polling = false;
        }
    }"
    x-init="
        const initial = await $wire.getDuplicationProgress();
        if (initial && initial.status === 'in_progress') {
            progress = initial;
            startPolling();
        } else if (initial && (initial.status === 'completed' || initial.status === 'failed')) {
            progress = initial;
        }
    "
    @duplication-started.window="startPolling()"
>
    <template x-if="progress">
        <div class="mb-6 fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 overflow-hidden">
            {{-- Цветная полоска сверху --}}
            <div class="h-1"
                 :class="{
                    'bg-primary-500': progress.status === 'in_progress',
                    'bg-success-500': progress.status === 'completed',
                    'bg-danger-500': progress.status === 'failed',
                 }">
                <template x-if="progress.status === 'in_progress'">
                    <div class="h-full bg-primary-600 transition-all duration-500 ease-out"
                         :style="'width: ' + percentage + '%'"></div>
                </template>
            </div>

            <div class="p-4">
                {{-- In Progress --}}
                <template x-if="progress.status === 'in_progress'">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 mt-0.5">
                            <svg class="h-5 w-5 text-primary-500 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-950 dark:text-white">
                                Дублирование товаров
                            </p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Скопировано <span class="font-semibold text-primary-600 dark:text-primary-400" x-text="progress.copied"></span>
                                из <span class="font-semibold" x-text="progress.total"></span>
                                (<span x-text="percentage"></span>%)
                                <template x-if="progress.skipped > 0">
                                    <span> · пропущено: <span x-text="progress.skipped"></span></span>
                                </template>
                            </p>
                            {{-- Прогресс-бар --}}
                            <div class="mt-3 w-full bg-gray-100 dark:bg-gray-800 rounded-full h-2">
                                <div class="bg-primary-500 h-2 rounded-full transition-all duration-500 ease-out"
                                     :style="'width: ' + percentage + '%'"></div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Completed --}}
                <template x-if="progress.status === 'completed'">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 mt-0.5">
                            <svg class="h-5 w-5 text-success-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-950 dark:text-white">
                                Дублирование завершено
                            </p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Скопировано: <span class="font-semibold text-success-600 dark:text-success-400" x-text="progress.copied"></span>,
                                пропущено: <span class="font-semibold" x-text="progress.skipped"></span>,
                                всего: <span class="font-semibold" x-text="progress.total"></span>
                            </p>
                        </div>
                        <button @click="dismiss()"
                                class="flex-shrink-0 rounded-lg p-1.5 text-gray-400 hover:text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-800 dark:hover:text-gray-300 transition">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                            </svg>
                        </button>
                    </div>
                </template>

                {{-- Failed --}}
                <template x-if="progress.status === 'failed'">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 mt-0.5">
                            <svg class="h-5 w-5 text-danger-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-950 dark:text-white">
                                Ошибка дублирования
                            </p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                <span x-text="progress.error || 'Неизвестная ошибка'"></span>
                                <template x-if="progress.copied > 0">
                                    <span> · скопировано до ошибки: <span class="font-semibold" x-text="progress.copied"></span></span>
                                </template>
                            </p>
                        </div>
                        <button @click="dismiss()"
                                class="flex-shrink-0 rounded-lg p-1.5 text-gray-400 hover:text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-800 dark:hover:text-gray-300 transition">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                            </svg>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </template>
</div>
