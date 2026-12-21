import { useEffect, useState } from 'react';
import { bonusService, type BonusQuoteRequest, type BonusQuoteResponse } from '@/api/services/bonusService';

type QuoteResult = {
    request: BonusQuoteRequest;
    quote: BonusQuoteResponse | null;
    error: string | null;
};

export function useBonusQuote(request: BonusQuoteRequest | null, scope: string | null = null) {
    const [result, setResult] = useState<QuoteResult | null>(null);
    const [lastSuccess, setLastSuccess] = useState<{ scope: string; quote: BonusQuoteResponse } | null>(null);

    useEffect(() => {
        if (scope === null) setLastSuccess(null);
    }, [scope]);

    useEffect(() => {
        if (!request) return;

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            try {
                const quote = await bonusService.quote(request, controller.signal);
                if (controller.signal.aborted) return;

                setResult({ request, quote, error: null });
                if (scope !== null) setLastSuccess({ scope, quote });
            } catch (error) {
                if (controller.signal.aborted) return;

                const failure = error as { response?: { data?: { errors?: { bonus_points?: string[] } } }; message?: string };
                setResult({
                    request,
                    quote: null,
                    error: failure.response?.data?.errors?.bonus_points?.[0] ?? failure.message ?? 'Не удалось рассчитать бонусы.',
                });
            }
        }, 150);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [request, scope]);

    const current = request && result?.request === request ? result : null;

    return {
        quote: current?.quote,
        error: current?.error,
        loading: Boolean(request && !current),
        lastQuote: lastSuccess?.scope === scope ? lastSuccess?.quote : undefined,
    };
}
