/**
 * ModalsContext - Глобальный контекст для управления модальными окнами
 *
 * Позволяет открывать/закрывать модальные окна из любого места приложения
 */

import React, { createContext, useContext, useState, useCallback, useEffect } from 'react';
import { Product } from '@/api/types';
import { TokenManager } from '@/api/utils/tokenManager';
import { getUtmFromCookies } from '@/api/utils/utmManager';
import { useAuth, useCart, useCity, useStores, useProducts } from '@/hooks';
import { orderService, yandexMetrikaService } from '@/api/services';
import {
    AuthModal,
    ProfileModal,
    AddressesModal,
    ProductModal,
    CheckoutModal,
    CategoriesModal,
    CartModal,
    DeliveryPickupModal,
} from '@/components/modals';
import ExtrasModal, { EXTRAS_CATEGORY_IDS } from '@/components/modals/ExtrasModal';
import CookieConsentBanner from '@/components/modals/legal-modals/CookieConsentBanner';
import { MobileBottomMenu } from '@/components';

interface ModalsContextType {
    // Открытие модальных окон
    openAuthModal: () => void;
    openProfileModal: () => void;
    openProfileModalWithOrder: (orderId: number) => void;
    openAddressesModal: () => void;
    openProductModal: (product: Product) => void;
    openCheckoutModal: () => void;
    openCategoriesModal: () => void;
    openCartModal: () => void;
    openDeliveryPickupModal: () => void;

    // Закрытие модальных окон
    closeAllModals: () => void;
}

const ModalsContext = createContext<ModalsContextType | undefined>(undefined);

export const useModals = () => {
    const context = useContext(ModalsContext);
    if (!context) {
        throw new Error('useModals must be used within a ModalsProvider');
    }
    return context;
};

interface ModalsProviderProps {
    children: React.ReactNode;
}

export const ModalsProvider: React.FC<ModalsProviderProps> = ({ children }) => {
    const { user, getProfile } = useAuth();
    const { items: cartItems, total: cartTotal, clearCart, validateCart } = useCart();
    const { selectedCityId, selectedStoreId, isInitialized: cityInitialized, needsCitySelection } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });

    // Состояния модальных окон
    const [authModalOpen, setAuthModalOpen] = useState(false);
    const [profileModalOpen, setProfileModalOpen] = useState(false);
    const [profileInitialOrderId, setProfileInitialOrderId] = useState<number | null>(null);
    const [addressesModalOpen, setAddressesModalOpen] = useState(false);
    const [productModalOpen, setProductModalOpen] = useState(false);
    const [selectedProduct, setSelectedProduct] = useState<Product | null>(null);
    const [checkoutModalOpen, setCheckoutModalOpen] = useState(false);
    const [categoriesModalOpen, setCategoriesModalOpen] = useState(false);
    const [cartModalOpen, setCartModalOpen] = useState(false);
    const [deliveryPickupModalOpen, setDeliveryPickupModalOpen] = useState(false);
    const [extrasModalOpen, setExtrasModalOpen] = useState(false);
    const [unavailableProducts, setUnavailableProducts] = useState<Array<{ id: number; name: string; image: string | null; reason: string }>>([]);
    const [unavailableModalOpen, setUnavailableModalOpen] = useState(false);

    // Авто-открытие выбора города при первом визите (нет куки и не авторизован)
    useEffect(() => {
        if (cityInitialized && needsCitySelection) {
            setDeliveryPickupModalOpen(true);
        }
    }, [cityInitialized, needsCitySelection]);

    // Обработка URL параметров при возврате из YooKassa
    useEffect(() => {
        const urlParams = new URLSearchParams(window.location.search);
        const orderSuccess = urlParams.get('order_success');
        const orderPending = urlParams.get('order_pending');
        const orderCancelled = urlParams.get('order_cancelled');
        const authToken = urlParams.get('auth_token');

        // Очищаем URL от параметров
        const cleanUrl = () => {
            const url = new URL(window.location.href);
            url.searchParams.delete('order_success');
            url.searchParams.delete('order_pending');
            url.searchParams.delete('order_cancelled');
            url.searchParams.delete('auth_token');
            window.history.replaceState({}, '', url.toString());
        };

        // Если есть auth_token — авторизуем пользователя (гостевой заказ)
        if (authToken) {
            TokenManager.setToken(authToken);
            // Загружаем профиль пользователя
            getProfile().catch(console.error);
        }

        if (orderSuccess) {
            const orderId = parseInt(orderSuccess, 10);
            if (!isNaN(orderId)) {
                setProfileInitialOrderId(orderId);
                setProfileModalOpen(true);
            }
            cleanUrl();
        } else if (orderPending) {
            // Платёж ещё обрабатывается
            alert('Ваш платёж обрабатывается. Статус заказа будет обновлён автоматически.');
            cleanUrl();
        } else if (orderCancelled) {
            // Заказ отменён или оплата не прошла
            alert('Оплата не была завершена. Заказ будет отменён.');
            cleanUrl();
        }
    }, [getProfile]);

    // Функции открытия модальных окон
    const openAuthModal = useCallback(() => setAuthModalOpen(true), []);
    const openProfileModal = useCallback(() => {
        setProfileInitialOrderId(null);
        setProfileModalOpen(true);
    }, []);
    const openProfileModalWithOrder = useCallback((orderId: number) => {
        setProfileInitialOrderId(orderId);
        setProfileModalOpen(true);
    }, []);
    const openAddressesModal = useCallback(() => setAddressesModalOpen(true), []);
    const openProductModal = useCallback((product: Product) => {
        setSelectedProduct(product);
        setProductModalOpen(true);
    }, []);
    const openCheckoutModal = useCallback(async () => {
        // Валидация корзины перед открытием чекаута
        const unavailable = await validateCart();
        if (unavailable.length > 0) {
            setUnavailableProducts(unavailable);
            setUnavailableModalOpen(true);
            return; // Не открываем чекаут
        }
        setCheckoutModalOpen(true);
    }, [validateCart]);
    const openCategoriesModal = useCallback(() => setCategoriesModalOpen(true), []);
    const openCartModal = useCallback(() => setCartModalOpen(true), []);
    const openDeliveryPickupModal = useCallback(() => setDeliveryPickupModalOpen(true), []);

    // Предзагрузка доп товаров (открытки и игрушки) для текущего города
    const { products: extrasCards, loading: extrasCardsLoading } = useProducts(
        { category_id: 21, city_id: selectedCityId || undefined, sort_by: 'price', sort_order: 'asc', limit: 12 },
        { enabled: cityInitialized }
    );
    const { products: extrasToys, loading: extrasToysLoading } = useProducts(
        { category_id: 24, city_id: selectedCityId || undefined, sort_by: 'price', sort_order: 'asc', limit: 12 },
        { enabled: cityInitialized }
    );

    // Открытие попапа доп товаров после добавления в корзину
    const handleAfterAddToCart = useCallback((product: Product) => {
        // Проверяем, что товар НЕ из категорий доп товаров (21-24)
        const isExtrasProduct = product.categories?.some(
            (cat) => EXTRAS_CATEGORY_IDS.includes(cat.id)
        );
        // Открываем только если товар не из доп категорий И хотя бы одна из категорий имеет товары
        if (!isExtrasProduct && (extrasCards.length > 0 || extrasToys.length > 0)) {
            // Небольшая задержка чтобы ProductModal успел закрыться
            setTimeout(() => setExtrasModalOpen(true), 350);
        }
    }, [extrasCards.length, extrasToys.length]);

    const closeAllModals = useCallback(() => {
        setAuthModalOpen(false);
        setProfileModalOpen(false);
        setAddressesModalOpen(false);
        setProductModalOpen(false);
        setCheckoutModalOpen(false);
        setCategoriesModalOpen(false);
        setCartModalOpen(false);
        setDeliveryPickupModalOpen(false);
        setExtrasModalOpen(false);
    }, []);

    // Обработчики
    const handleLoginClick = () => {
        if (user) {
            setProfileModalOpen(true);
        } else {
            setAuthModalOpen(true);
        }
    };

    const handleMobileCartClick = () => {
        setCartModalOpen(true);
    };

    const handleCheckoutSubmit = async (data: {
        deliveryType: 'delivery' | 'pickup';
        address?: string;
        recipientName: string;
        recipientPhone: string;
        deliveryDate: string;
        deliveryTime: string;
        cardMessage?: string;
        comment?: string;
        paymentType: 'online' | 'on_delivery' | 'yandex_pay';
        isAnonymous: boolean;
        latitude?: number | null;
        longitude?: number | null;
        promoCode?: string;
        bonusPoints?: number;
        cityId?: number | null;
        storeId?: number | null;
        expectedDeliveryStoreId?: number | null;
        // Данные заказчика для гостевых заказов
        customerName?: string;
        customerPhone?: string;
        customerEmail?: string;
        // Метод оплаты Yandex Pay
        yandexPayMethod?: 'SPLIT' | 'CARD';
    }) => {
        try {
            if (stores.length === 0) {
                alert('Магазин в выбранном городе не найден');
                return;
            }

            const activeStore = stores.find(s => s.id === data.storeId) ?? stores.find(s => s.id === selectedStoreId) ?? stores[0];
            const orderData: any = {
                store_id: activeStore.id,
                expected_delivery_store_id: data.expectedDeliveryStoreId ?? undefined,
                city_id: data.cityId || selectedCityId,
                delivery_type: data.deliveryType,
                delivery_address: data.deliveryType === 'delivery' ? data.address : undefined,
                delivery_latitude: data.deliveryType === 'delivery' && data.latitude != null ? data.latitude.toString() : undefined,
                delivery_longitude: data.deliveryType === 'delivery' && data.longitude != null ? data.longitude.toString() : undefined,
                recipient_name: data.recipientName,
                recipient_phone: data.recipientPhone,
                delivery_date: data.deliveryDate,
                delivery_time: data.deliveryTime,
                card_text: data.cardMessage || undefined,
                comment: data.comment || undefined,
                payment_type: data.paymentType,
                yandex_pay_method: data.yandexPayMethod || undefined,
                is_anonymous: data.isAnonymous,
                promo_code: data.promoCode || undefined,
                bonus_points: data.bonusPoints || undefined,
                items: cartItems.map(item => ({
                    product_id: item.id,
                    quantity: item.quantity,
                    price: parseFloat(item.price),
                })),
            };

            // Если пользователь не авторизован — добавляем данные заказчика для гостевого заказа
            if (!user) {
                orderData.customer_name = data.customerName;
                orderData.customer_phone = data.customerPhone;
                orderData.customer_email = data.customerEmail;
            }

            // Извлекаем UTM-метки из cookies и добавляем в заказ
            const utmParams = getUtmFromCookies();
            if (utmParams.utm_source) orderData.utm_source = utmParams.utm_source;
            if (utmParams.utm_medium) orderData.utm_medium = utmParams.utm_medium;
            if (utmParams.utm_campaign) orderData.utm_campaign = utmParams.utm_campaign;
            if (utmParams.utm_content) orderData.utm_content = utmParams.utm_content;
            if (utmParams.utm_term) orderData.utm_term = utmParams.utm_term;
            if (utmParams.from) orderData.from = utmParams.from;

            const response = await orderService.createOrder(orderData);

            // Если это был гостевой заказ и вернулся токен — сохраняем его
            if (response.auth_token) {
                TokenManager.setToken(response.auth_token);
                // Загружаем профиль нового пользователя
                getProfile().catch(console.error);
            }

            const validCartItems = cartItems.filter(item => item && item.id);
            if (validCartItems.length > 0) {
                const totalPrice = validCartItems.reduce((sum, item) => sum + parseFloat(item.price) * item.quantity, 0);
                yandexMetrikaService.purchase(
                    response.order.order_number,
                    validCartItems.map(item => ({
                        product: {
                            id: item.id,
                            name: item.name,
                            price: item.price,
                            categories: item.category ? [{ id: 0, name: item.category, slug: '' }] : [],
                            sale_price: '',
                            image: '',
                            width: 0,
                            height: 0,
                            tags: []
                        },
                        quantity: item.quantity,
                        category: item.category
                    })),
                    totalPrice
                );
            }

            clearCart();
            setCheckoutModalOpen(false);

            // Открываем профиль с детальной информацией о созданном заказе
            if (response.payment_url) {
                // Если есть ссылка на оплату — переходим на неё
                window.location.href = response.payment_url;
            } else {
                // Иначе показываем детали заказа в профиле
                setProfileInitialOrderId(response.order.id);
                setProfileModalOpen(true);
            }
        } catch (error: any) {
            if (error.response?.data?.errors?.bonus_points?.length) throw error;

            const serverError = error.response?.data?.error || error.response?.data?.message || '';
            const serverMessage = error.response?.data?.message || '';
            const status = error.response?.status || error.status || '';
            console.error('Ошибка при создании заказа:', {
                status,
                message: serverMessage,
                error: serverError,
                validationErrors: error.response?.data?.errors,
                fullResponse: error.response?.data,
            });
            alert(
                `Ошибка при оформлении заказа (${status}):\n${serverMessage}${serverError && serverError !== serverMessage ? '\n' + serverError : ''}`
            );
            throw error;
        }
    };

    const contextValue: ModalsContextType = {
        openAuthModal,
        openProfileModal,
        openProfileModalWithOrder,
        openAddressesModal,
        openProductModal,
        openCheckoutModal,
        openCategoriesModal,
        openCartModal,
        openDeliveryPickupModal,
        closeAllModals,
    };

    return (
        <ModalsContext.Provider value={contextValue}>
            {children}

            {/* Модальные окна */}
            <AuthModal
                isOpen={authModalOpen}
                onClose={() => setAuthModalOpen(false)}
            />

            <ProfileModal
                isOpen={profileModalOpen}
                onClose={() => {
                    setProfileModalOpen(false);
                    setProfileInitialOrderId(null);
                }}
                initialOrderId={profileInitialOrderId}
            />

            <AddressesModal
                isOpen={addressesModalOpen}
                onClose={() => setAddressesModalOpen(false)}
            />

            <ProductModal
                isOpen={productModalOpen}
                onClose={() => setProductModalOpen(false)}
                product={selectedProduct}
                onAfterAddToCart={handleAfterAddToCart}
            />

            <ExtrasModal
                isOpen={extrasModalOpen}
                onClose={() => setExtrasModalOpen(false)}
                onSkip={() => {
                    setExtrasModalOpen(false);
                    setCartModalOpen(true);
                }}
                cards={extrasCards}
                toys={extrasToys}
                cardsLoading={extrasCardsLoading}
                toysLoading={extrasToysLoading}
            />

            <CheckoutModal
                isOpen={checkoutModalOpen}
                onClose={() => setCheckoutModalOpen(false)}
                items={cartItems}
                onSubmit={handleCheckoutSubmit}
            />

            <CategoriesModal
                isOpen={categoriesModalOpen}
                onClose={() => setCategoriesModalOpen(false)}
            />

            <CartModal
                isOpen={cartModalOpen}
                onClose={() => setCartModalOpen(false)}
                onCheckout={async () => {
                    setCartModalOpen(false);
                    const unavailable = await validateCart();
                    if (unavailable.length > 0) {
                        setUnavailableProducts(unavailable);
                        setUnavailableModalOpen(true);
                        return;
                    }
                    setCheckoutModalOpen(true);
                }}
            />

            <DeliveryPickupModal
                isOpen={deliveryPickupModalOpen}
                onClose={() => setDeliveryPickupModalOpen(false)}
            />

            {/* Уведомление о недоступных товарах */}
            {unavailableModalOpen && (
                <div className="unavailable-products-overlay" onClick={() => setUnavailableModalOpen(false)}>
                    <div className="unavailable-products-popup" onClick={e => e.stopPropagation()}>
                        <button className="unavailable-products-close" onClick={() => setUnavailableModalOpen(false)}>✕</button>
                        <div className="unavailable-products-icon">😔</div>
                        <h3 className="unavailable-products-title">К сожалению, некоторые товары больше недоступны</h3>
                        <p className="unavailable-products-text">
                            Следующие товары были убраны из корзины, так как они раскуплены или недоступны в вашем городе:
                        </p>
                        <ul className="unavailable-products-list">
                            {unavailableProducts.map(p => (
                                <li key={p.id} className="unavailable-products-item">
                                    {p.image && <img src={p.image} alt={p.name} className="unavailable-products-item-image" />}
                                    <span className="unavailable-products-item-name">{p.name}</span>
                                </li>
                            ))}
                        </ul>
                        <button
                            className="unavailable-products-button"
                            onClick={() => setUnavailableModalOpen(false)}
                        >
                            Понятно
                        </button>
                    </div>
                </div>
            )}

            {/* Баннер согласия с cookie */}
            <CookieConsentBanner />

            {/* Мобильное нижнее меню */}
            <MobileBottomMenu
                onProfileClick={handleLoginClick}
                onCatalogClick={() => setCategoriesModalOpen(true)}
                onCartClick={handleMobileCartClick}
                cartItemsCount={cartItems.reduce((sum, item) => sum + item.quantity, 0)}
                cartTotal={cartTotal}
            />
        </ModalsContext.Provider>
    );
};

export default ModalsContext;
