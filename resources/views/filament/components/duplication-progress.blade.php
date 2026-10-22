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
        <div style="margin-bottom: 24px; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1), 0 1px 2px rgba(0,0,0,0.06); border: 1px solid rgba(0,0,0,0.07);">

            {{-- Цветная полоска сверху --}}
            <div style="height: 4px;"
                 :style="'background-color:' + (progress.status === 'in_progress' ? '#e5e7eb' : progress.status === 'completed' ? '#22c55e' : '#ef4444')">
                <template x-if="progress.status === 'in_progress'">
                    <div style="height: 100%; background-color: #3b82f6; transition: width 0.5s ease-out;"
                         :style="'width:' + percentage + '%'"></div>
                </template>
            </div>

            <div style="padding: 16px; background: white;">
                <template x-if="progress.current_city">
                    <p style="font-size: 13px; margin-bottom: 8px;" x-text="'Город: ' + progress.current_city"></p>
                </template>
                <template x-for="city in (progress.cities || [])" :key="city.id">
                    <p style="font-size: 13px; margin-bottom: 4px;">
                        <span x-text="city.name"></span>:
                        скопировано <span x-text="city.copied"></span>,
                        пропущено <span x-text="city.skipped"></span>
                        из <span x-text="city.total"></span>
                    </p>
                </template>
                {{-- In Progress --}}
                <template x-if="progress.status === 'in_progress'">
                    <div style="display: flex; align-items: flex-start; gap: 12px;">
                        <div style="flex-shrink: 0; margin-top: 2px;">
                            <svg style="width: 20px; height: 20px; color: #3b82f6; animation: spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <p style="font-size: 14px; font-weight: 600; color: #111827; margin: 0;">
                                Дублирование товаров
                            </p>
                            <p style="margin-top: 4px; font-size: 13px; color: #6b7280;">
                                Обработано
                                <span style="font-weight: 700; color: #3b82f6;" x-text="progress.copied + progress.skipped"></span>
                                из <span style="font-weight: 600;" x-text="progress.total"></span>
                                (<span x-text="percentage"></span>%)
                                <template x-if="progress.skipped > 0">
                                    <span> · пропущено: <span x-text="progress.skipped"></span></span>
                                </template>
                            </p>
                            <div style="margin-top: 10px; width: 100%; background: #f3f4f6; border-radius: 9999px; height: 8px;">
                                <div style="background: #3b82f6; height: 8px; border-radius: 9999px; transition: width 0.5s ease-out;"
                                     :style="'width:' + percentage + '%'"></div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Completed --}}
                <template x-if="progress.status === 'completed'">
                    <div style="display: flex; align-items: flex-start; gap: 12px;">
                        <div style="flex-shrink: 0; margin-top: 2px;">
                            <svg style="width: 20px; height: 20px; color: #22c55e;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <p style="font-size: 14px; font-weight: 600; color: #111827; margin: 0;">
                                Дублирование завершено
                            </p>
                            <p style="margin-top: 4px; font-size: 13px; color: #6b7280;">
                                Скопировано: <span style="font-weight: 700; color: #22c55e;" x-text="progress.copied"></span>,
                                пропущено: <span style="font-weight: 600;" x-text="progress.skipped"></span>,
                                всего: <span style="font-weight: 600;" x-text="progress.total"></span>
                            </p>
                        </div>
                        <button @click="dismiss()"
                                style="flex-shrink: 0; padding: 6px; border-radius: 8px; border: none; background: none; color: #9ca3af; cursor: pointer;"
                                onmouseover="this.style.color='#6b7280'; this.style.background='#f3f4f6'"
                                onmouseout="this.style.color='#9ca3af'; this.style.background='none'">
                            <svg style="width: 20px; height: 20px;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                            </svg>
                        </button>
                    </div>
                </template>

                {{-- Failed --}}
                <template x-if="progress.status === 'failed'">
                    <div style="display: flex; align-items: flex-start; gap: 12px;">
                        <div style="flex-shrink: 0; margin-top: 2px;">
                            <svg style="width: 20px; height: 20px; color: #ef4444;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <p style="font-size: 14px; font-weight: 600; color: #111827; margin: 0;">
                                Ошибка дублирования
                            </p>
                            <p style="margin-top: 4px; font-size: 13px; color: #6b7280;">
                                <span x-text="progress.error || 'Неизвестная ошибка'"></span>
                                <template x-if="progress.copied > 0">
                                    <span> · скопировано до ошибки: <span style="font-weight: 600;" x-text="progress.copied"></span></span>
                                </template>
                            </p>
                        </div>
                        <button @click="dismiss()"
                                style="flex-shrink: 0; padding: 6px; border-radius: 8px; border: none; background: none; color: #9ca3af; cursor: pointer;"
                                onmouseover="this.style.color='#6b7280'; this.style.background='#f3f4f6'"
                                onmouseout="this.style.color='#9ca3af'; this.style.background='none'">
                            <svg style="width: 20px; height: 20px;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                            </svg>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </template>

    <style>
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
</div>
