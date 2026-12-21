/**
 * Cart Service
 * Сервис для валидации корзины
 */

import apiClient from '../config/apiClient';
import { API_ENDPOINTS } from '../config/apiConfig';

export interface UnavailableProduct {
    id: number;
    name: string;
    image: string | null;
    reason: 'inactive' | 'wrong_city';
}

interface CartValidateResponse {
    success: boolean;
    unavailable: UnavailableProduct[];
}

export const cartService = {
    async quoteBonusPoints(
        items: { product_id: number; quantity: number }[],
        cityId: number,
        signal: AbortSignal,
    ): Promise<number> {
        const { data } = await apiClient.post<{ enabled: boolean; earned_points?: number }>(
            API_ENDPOINTS.BONUS_QUOTE,
            { city_id: cityId, items },
            { signal },
        );

        return data.enabled ? data.earned_points ?? 0 : 0;
    },

    /**
     * Валидация товаров корзины: проверка активности и принадлежности городу
     */
    async validate(productIds: number[], cityId?: number | null): Promise<UnavailableProduct[]> {
        const response = await apiClient.post<CartValidateResponse>(
            API_ENDPOINTS.CART_VALIDATE,
            {
                product_ids: productIds,
                city_id: cityId || undefined,
            }
        );
        return response.data.unavailable;
    },
};
