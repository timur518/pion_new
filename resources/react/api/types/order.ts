/**
 * Order Types
 * Типы для заказов
 */

import { BaseModel, Timestamps } from './common';
import { User } from './auth';

export interface OrderBonusOperation {
    operation: 'credit' | 'debit';
    points: number;
    status: 'pending' | 'approved' | 'cancelled';
    reversal_delta: number | null;
}

export interface Order extends BaseModel, Timestamps {
    order_number: string;
    user_id?: number;
    city_id: number;
    store_id: number;
    status: OrderStatus;
    payment_type: PaymentType;
    payment_status: PaymentStatus;
    delivery_type: DeliveryType;
    delivery_date: string;
    delivery_time: string | null;
    delivery_address: string | null;
    delivery_cost: string;
    delivery_zone_id: number | null;
    recipient_name: string;
    recipient_phone: string;
    recipient_social: string | null;
    comment: string | null;
    promo_code: string | null;
    discount_amount: string;
    discount: string;
    subtotal: string;
    total: string;
    payment_id: string | null;
    payment_url: string | null;
    is_anonymous: boolean;
    customer_phone?: string | null;
    courier: string | null;
    items: OrderItem[];
    bonuses?: OrderBonusOperation[];
    user?: Pick<User, 'id' | 'name' | 'email' | 'phone'>;
    city?: {
        id: number;
        name: string;
    };
    store?: {
        id: number;
        phone: string | null;
        social_links: {
            max_chat: string | null;
            telegram_chat: string | null;
        };
    };
}

export interface OrderItem extends BaseModel {
    order_id: number;
    product_id: number;
    product_name: string;
    quantity: number;
    price: string;
    total: string;
    product?: {
        id: number;
        name: string;
        images: Array<{
            id: number;
            url: string;
            sort_order: number;
        }>;
    };
}

export interface CreateOrderData {
    city_id: number;
    store_id: number;
    payment_type: Exclude<PaymentType, 'offline_sale'>;
    delivery_type: DeliveryType;
    delivery_date: string;
    delivery_time: string;
    delivery_address?: string;
    delivery_latitude?: string;
    delivery_longitude?: string;
    recipient_name: string;
    recipient_phone: string;
    recipient_social?: string;
    comment?: string;
    promo_code?: string;
    bonus_points?: number;
    is_anonymous?: boolean;
    items: OrderItemData[];
    // Данные заказчика для гостевых заказов
    customer_name?: string;
    customer_phone?: string;
    customer_email?: string;
    // UTM-метки и источник для аналитики
    utm_source?: string;
    utm_medium?: string;
    utm_campaign?: string;
    utm_content?: string;
    utm_term?: string;
    from?: string;
    // Метод оплаты Yandex Pay (SPLIT или CARD)
    yandex_pay_method?: 'SPLIT' | 'CARD';
}

export interface CreateOrderResponse {
    message: string;
    order: Order;
    payment_url?: string;
    // Данные авторизации для гостевых заказов
    auth_token?: string;
    is_new_user?: boolean;
}

export interface OrderItemData {
    product_id: number;
    quantity: number;
}

export type OrderStatus = 'new' | 'processing' | 'assembling' | 'awaiting_delivery' | 'delivering' | 'completed' | 'cancelled';
export type PaymentType = 'on_delivery' | 'online' | 'yandex_pay' | 'offline_sale';
export type PaymentStatus = 'pending' | 'succeeded' | 'cancelled';
export type DeliveryType = 'delivery' | 'pickup';

export interface PromoCodeValidation {
    code: string;
    items: Array<{
        product_id: number;
        quantity: number;
    }>;
    customer_phone?: string;
    city_id?: number | null;
    delivery_date?: string | null;
}

export interface PromoCodeResponse {
    valid: boolean;
    promo_code?: {
        code: string;
        discount_type: 'percentage' | 'fixed';
        discount_value: number;
    };
    calculation?: {
        subtotal: number;
        discount: number;
        total: number;
    };
    message?: string;
}

export interface DeliveryCalculation {
    latitude: number;
    longitude: number;
    store_id: number;
    subtotal: number;
    delivery_time?: string;
    delivery_date?: string;
}

export interface DeliveryCalculationResponse {
    success: boolean;
    data: {
        store_id: number;
        zone_id: number;
        zone_name: string;
        delivery_cost: number;
        is_free: boolean;
        is_night_delivery: boolean;
        min_free_delivery_amount: number | null;
        message: string | null;
    } | null;
    message: string | null;
}
