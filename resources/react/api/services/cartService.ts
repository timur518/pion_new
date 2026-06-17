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
