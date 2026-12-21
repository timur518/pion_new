import { useEffect, useState } from 'react';
import { bonusService, type BonusQuoteRequest, type BonusQuoteResponse } from '@/api/services/bonusService';

type QuoteResult = {
    request: BonusQuoteRequest;
    quote: BonusQuoteResponse | null;
    error: string | null;
};

export function useBonusQuote(request: BonusQuoteRequest | null) {
    const [result, setResult] = useState<QuoteResult | null>(null);

    useEffect(() => {
        if (!request) return;

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            try {
                const quote = await bonusService.quote(request, controller.signal);
                if (!controller.signal.aborted) setResult({ request, quote, error: null });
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
    }, [request]);

    const current = request && result?.request === request ? result : null;

    return { quote: current?.quote, error: current?.error, loading: Boolean(request && !current) };
}
