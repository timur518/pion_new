const METRIKA_TAG = 'https://mc.yandex.ru/metrika/tag.js';

type MetrikaCommand =
    | [id: number, method: 'init', options: Record<string, unknown>]
    | [id: number, method: 'destruct'];

type MetrikaWindow = Window & {
    ym?: ((...command: MetrikaCommand) => void) & {
        a?: MetrikaCommand[];
        l?: number;
    };
    Ya?: {
        Metrika2?: unknown;
        _metrika?: { getCounters?: () => Array<{ id: number | string }> };
    };
};

export function startStoreMetrikaCounter(counterId: number): () => void {
    const metrika = window as MetrikaWindow;
    if (!metrika.ym) {
        const queue: NonNullable<MetrikaWindow['ym']> = (...command) => {
            (queue.a ??= []).push(command);
        };
        queue.l = Date.now();
        metrika.ym = queue;
    }

    if (metrika.ym.a?.some(([id, method]) => Number(id) === counterId && method === 'init')) {
        return () => {};
    }

    let initialized = false;
    const initialize = () => {
        // Один и тот же номер может уже использоваться общим счётчиком сайта.
        if (metrika.Ya?._metrika?.getCounters?.().some(counter => Number(counter.id) === counterId)) return;

        metrika.ym?.(counterId, 'init', {
            webvisor: true,
            clickmap: true,
            ecommerce: 'dataLayer',
            referrer: document.referrer,
            url: window.location.href,
            accurateTrackBounce: true,
            trackLinks: true,
        });
        initialized = true;
    };

    let script: HTMLScriptElement | undefined;
    if (metrika.Ya?.Metrika2) {
        initialize();
    } else {
        script = Array.from(document.scripts).find(tag => tag.src.split('?')[0] === METRIKA_TAG);
        if (script) {
            script.addEventListener('load', initialize, { once: true });
        } else {
            script = document.createElement('script');
            script.async = true;
            script.src = METRIKA_TAG;
            script.addEventListener('load', initialize, { once: true });
            script.addEventListener('error', () => script?.remove(), { once: true });
            document.head.appendChild(script);
        }
    }

    return () => {
        script?.removeEventListener('load', initialize);
        // Библиотека общая. Останавливаем только счётчик, запущенный для магазина.
        if (initialized) metrika.ym?.(counterId, 'destruct');
    };
}
