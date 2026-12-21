/**
 * CartContext - Контекст корзины
 */

import React, { createContext, useState, useEffect, useRef, useContext, useCallback, ReactNode } from 'react';
import { CityContext } from './CityContext';
import { useSettings } from './SettingsContext';
import { cartService } from '@/api/services';
import type { UnavailableProduct } from '@/api/services';

export interface CartItem {
    id: number;
    name: string;
    price: string;
    original_price?: string; // Оригинальная цена до скидки (для отображения)
    quantity: number;
    image?: string;
    category?: string; // Добавляем категорию
}

interface CartContextType {
    items: CartItem[];
    addItem: (item: { id: number; name: string; price: string; original_price?: string; quantity: number; image?: string; category?: string }) => void;
    removeItem: (id: number) => void;
    updateQuantity: (id: number, quantity: number) => void;
    clearCart: () => void;
    total: number;
    itemsCount: number;
    earnedBonusPoints: number;
    /** Проверяет товары корзины на активность. Возвращает список невалидных и удаляет их из корзины. */
    validateCart: () => Promise<UnavailableProduct[]>;
}

export const CartContext = createContext<CartContextType | undefined>(undefined);

interface CartProviderProps {
    children: ReactNode;
}

const CART_STORAGE_KEY = 'flower_shop_cart';

export const CartProvider: React.FC<CartProviderProps> = ({ children }) => {
    const [items, setItems] = useState<CartItem[]>([]);
    const { settings, loading: settingsLoading, error: settingsError } = useSettings();
    const bonusesEnabled = !settingsLoading && !settingsError && settings?.bonus_enabled === true;
    const [bonusQuote, setBonusQuote] = useState<{ items: CartItem[]; cityId: number; points: number } | null>(null);
    const cityContext = useContext(CityContext);
    const selectedCityId = cityContext?.selectedCityId ?? null;
    const prevCityIdRef = useRef<number | null>(null);

    // Загрузка корзины из localStorage при монтировании
    useEffect(() => {
        const savedCart = localStorage.getItem(CART_STORAGE_KEY);
        if (savedCart) {
            try {
                setItems(JSON.parse(savedCart));
            } catch (error) {
                console.error('Ошибка загрузки корзины:', error);
            }
        }
    }, []);

    // Сохранение корзины в localStorage при изменении
    useEffect(() => {
        localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(items));
    }, [items]);

    // Очистка корзины при смене города (не при первой инициализации)
    useEffect(() => {
        if (selectedCityId === null) return;

        const prevCityId = prevCityIdRef.current;
        prevCityIdRef.current = selectedCityId;

        // Пропускаем первую инициализацию (null → значение)
        if (prevCityId === null) return;

        // Город изменился — очищаем корзину, т.к. товары привязаны к городу
        if (prevCityId !== selectedCityId) {
            setItems([]);
        }
    }, [selectedCityId]);

    // Валидация корзины: проверяет активность товаров через API, удаляет невалидные, возвращает их список
    const validateCart = useCallback(async (): Promise<UnavailableProduct[]> => {
        if (items.length === 0) return [];

        try {
            const productIds = items.map(item => item.id);
            const unavailable = await cartService.validate(productIds, selectedCityId);

            if (unavailable.length > 0) {
                const unavailableIds = new Set(unavailable.map(u => u.id));
                setItems(prev => prev.filter(item => !unavailableIds.has(item.id)));
            }

            return unavailable;
        } catch (error) {
            console.error('Ошибка валидации корзины:', error);
            return [];
        }
    }, [items, selectedCityId]);

    // Автоматическая валидация при загрузке страницы (после инициализации города и загрузки корзины)
    const hasValidatedRef = useRef(false);
    useEffect(() => {
        if (selectedCityId && items.length > 0 && !hasValidatedRef.current) {
            hasValidatedRef.current = true;
            validateCart();
        }
    }, [selectedCityId, items.length > 0]);

    useEffect(() => {
        setBonusQuote(null);
        if (!bonusesEnabled || selectedCityId === null || items.length === 0) return;

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            try {
                const points = await cartService.quoteBonusPoints(
                    items.map(item => ({ product_id: item.id, quantity: item.quantity })),
                    selectedCityId,
                    controller.signal,
                );
                if (!controller.signal.aborted) {
                    setBonusQuote({ items, cityId: selectedCityId, points });
                }
            } catch {
                // A failed quote should leave the cart usable without an estimate.
            }
        }, 150);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [bonusesEnabled, items, selectedCityId]);

    const earnedBonusPoints = bonusesEnabled && bonusQuote?.items === items && bonusQuote.cityId === selectedCityId
        ? bonusQuote.points
        : 0;

    const addItem = (item: CartItem) => {
        setItems((prevItems) => {
            const existingItem = prevItems.find((i) => i.id === item.id);

            if (existingItem) {
                // Увеличиваем количество существующего товара
                return prevItems.map((i) =>
                    i.id === item.id
                        ? { ...i, quantity: i.quantity + item.quantity }
                        : i
                );
            } else {
                // Добавляем новый товар
                return [...prevItems, item];
            }
        });
    };

    const removeItem = (id: number) => {
        setItems((prevItems) => prevItems.filter((item) => item.id !== id));
    };

    const updateQuantity = (id: number, quantity: number) => {
        if (quantity <= 0) {
            removeItem(id);
            return;
        }

        setItems((prevItems) =>
            prevItems.map((item) =>
                item.id === id ? { ...item, quantity } : item
            )
        );
    };

    const clearCart = () => {
        setItems([]);
    };

    // Вычисление общей суммы
    const total = items.reduce((sum, item) => sum + parseFloat(item.price) * item.quantity, 0);

    // Вычисление общего количества товаров
    const itemsCount = items.reduce((count, item) => count + item.quantity, 0);

    const value: CartContextType = {
        items,
        addItem,
        removeItem,
        updateQuantity,
        clearCart,
        total,
        itemsCount,
        earnedBonusPoints,
        validateCart,
    };

    return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
};

