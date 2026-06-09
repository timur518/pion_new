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
        <div class="mb-4 rounded-xl border p-4"
             :class="{
                'border-blue-300 bg-blue-50 dark:border-blue-600 dark:bg-blue-950': progress.status === 'in_progress',
                'border-green-300 bg-green-50 dark:border-green-600 dark:bg-green-950': progress.status === 'completed',
                'border-red-300 bg-red-50 dark:border-red-600 dark:bg-red-950': progress.status === 'failed',
             }">

            {{-- In Progress --}}
            <template x-if="progress.status === 'in_progress'">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-blue-700 dark:text-blue-300">
                            Дублирование товаров...
                        </span>
                        <span class="text-sm text-blue-600 dark:text-blue-400">
                            Скопировано <span x-text="progress.copied"></span> из <span x-text="progress.total"></span>
                            (<span x-text="percentage"></span>%)
                            <template x-if="progress.skipped > 0">
                                <span>, пропущено: <span x-text="progress.skipped"></span></span>
                            </template>
                        </span>
                    </div>
                    <div class="w-full bg-blue-200 dark:bg-blue-800 rounded-full h-2.5">
                        <div class="bg-blue-600 dark:bg-blue-400 h-2.5 rounded-full transition-all duration-500"
                             :style="'width: ' + percentage + '%'"></div>
                    </div>
                </div>
            </template>

            {{-- Completed --}}
            <template x-if="progress.status === 'completed'">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-green-700 dark:text-green-300">
                        ✅ Дублирование завершено!
                        Скопировано: <span x-text="progress.copied"></span>,
                        пропущено: <span x-text="progress.skipped"></span>,
                        всего: <span x-text="progress.total"></span>
                    </span>
                    <button @click="dismiss()"
                            class="text-sm text-green-600 dark:text-green-400 hover:underline cursor-pointer">
                        Закрыть
                    </button>
                </div>
            </template>

            {{-- Failed --}}
            <template x-if="progress.status === 'failed'">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-red-700 dark:text-red-300">
                        ❌ Ошибка дублирования: <span x-text="progress.error || 'Неизвестная ошибка'"></span>
                        <template x-if="progress.copied > 0">
                            <span>(скопировано до ошибки: <span x-text="progress.copied"></span>)</span>
                        </template>
                    </span>
                    <button @click="dismiss()"
                            class="text-sm text-red-600 dark:text-red-400 hover:underline cursor-pointer">
                        Закрыть
                    </button>
                </div>
            </template>
        </div>
    </template>
</div>
