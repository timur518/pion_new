import apiClient from '../config/apiClient';
import { API_ENDPOINTS } from '../config/apiConfig';

export interface BonusQuoteRequest {
    city_id: number;
    store_id?: number;
    expected_delivery_store_id?: number;
    delivery_type?: 'delivery' | 'pickup';
    delivery_address?: string;
    delivery_latitude?: number;
    delivery_longitude?: number;
    delivery_date?: string;
    delivery_time?: string;
    customer_phone?: string;
    promo_code?: string;
    bonus_points?: number;
    items: { product_id: number; quantity: number }[];
}

export type BonusQuoteResponse = { enabled: false } | {
    enabled: true;
    earned_points: number;
    balance?: number;
    available_points: number;
    maximum_spend_points: number;
    minimum_spend_points: number;
    spending_unavailable_reason?: string | null;
    spent_points: number;
    total_kopecks: number;
};

export const bonusService = {
    async quote(request: BonusQuoteRequest, signal: AbortSignal): Promise<BonusQuoteResponse> {
        const { data } = await apiClient.post<BonusQuoteResponse>(
            API_ENDPOINTS.BONUS_QUOTE, request, { signal },
        );

        return data;
    },
};
