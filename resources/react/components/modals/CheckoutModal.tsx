/**
 * CheckoutModal - Модальное окно оформления заказа
 * Размер: 755x650px, прижат к правой части сайта
 */

import React, { useState, useEffect, useRef, useCallback } from 'react';
import { useAuth, useAddresses, useCity, useStores, useStore } from '@/hooks';
import { storeService, orderService } from '@/api/services';
import { DeliveryPeriod, Store } from '@/api/types';
import CollapsibleBlock from '../common/CollapsibleBlock';
import AddressAutocomplete from '../common/AddressAutocomplete';
import { PrivacyPolicyModal, CookiePolicyModal, DataProcessingConsentModal } from './legal-modals';

const YMAPS_API_KEY = import.meta.env.VITE_YANDEX_MAPS_API_KEY as string;

/* ─── Яндекс Карта с метками магазинов ─── */
interface CheckoutStoreMapProps {
    stores: Store[];
    selectedStoreId: number | null;
    onStoreSelect?: (storeId: number) => void;
}

const CheckoutStoreMap: React.FC<CheckoutStoreMapProps> = ({ stores, selectedStoreId, onStoreSelect }) => {
    const containerRef = useRef<HTMLDivElement>(null);
    const mapRef = useRef<any>(null);
    const placemarkRefs = useRef<Map<number, any>>(new Map());
    const onStoreSelectRef = useRef(onStoreSelect);
    onStoreSelectRef.current = onStoreSelect;

    const loadYmaps = useCallback((): Promise<any> => {
        return new Promise((resolve, reject) => {
            if ((window as any).ymaps) {
                (window as any).ymaps.ready(() => resolve((window as any).ymaps));
                return;
            }
            const script = document.createElement('script');
            script.src = `https://api-maps.yandex.ru/2.1/?apikey=${YMAPS_API_KEY}&lang=ru_RU`;
            script.async = true;
            script.onload = () => (window as any).ymaps.ready(() => resolve((window as any).ymaps));
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }, []);

    // Инициализация карты и маркеров
    useEffect(() => {
        if (!containerRef.current || stores.length === 0) return;
        let destroyed = false;

        // Центрируем на выбранном магазине или на первом
        const centerStore = stores.find(s => s.id === selectedStoreId) ?? stores[0];
        const centerLat = parseFloat(centerStore.latitude ?? '');
        const centerLng = parseFloat(centerStore.longitude ?? '');
        if (isNaN(centerLat) || isNaN(centerLng)) return;

        const zoom = stores.length === 1 ? 15 : 12;

        loadYmaps().then((ymaps: any) => {
            if (destroyed || !containerRef.current) return;

            const map = new ymaps.Map(containerRef.current, {
                center: [centerLat, centerLng],
                zoom,
                controls: ['zoomControl'],
            });
            mapRef.current = map;

            stores.forEach(store => {
                const lat = parseFloat(store.latitude ?? '');
                const lng = parseFloat(store.longitude ?? '');
                if (isNaN(lat) || isNaN(lng)) return;

                const isSelected = store.id === selectedStoreId;
                const placemark = new ymaps.Placemark(
                    [lat, lng],
                    { balloonContent: store.address },
                    {
                        preset: isSelected ? 'islands#redDotIconWithCaption' : 'islands#pinkDotIcon',
                        iconColor: isSelected ? '#CF0025' : '#FFAFBC',
                    }
                );
                if (onStoreSelectRef.current) {
                    placemark.events.add('click', () => onStoreSelectRef.current?.(store.id));
                }
                map.geoObjects.add(placemark);
                placemarkRefs.current.set(store.id, placemark);
            });

            // Подгоняем зум под все маркеры если их несколько
            if (stores.length > 1) {
                map.setBounds(map.geoObjects.getBounds(), { checkZoomRange: true, zoomMargin: 40 });
            }
        }).catch(console.error);

        return () => {
            destroyed = true;
            if (mapRef.current) {
                mapRef.current.destroy();
                mapRef.current = null;
            }
            placemarkRefs.current.clear();
        };
    // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [stores.length]);

    // Обновляем иконки при смене выбранного магазина
    useEffect(() => {
        placemarkRefs.current.forEach((placemark, storeId) => {
            const isSelected = storeId === selectedStoreId;
            placemark.options.set({
                preset: isSelected ? 'islands#redDotIconWithCaption' : 'islands#pinkDotIcon',
                iconColor: isSelected ? '#CF0025' : '#FFAFBC',
            });
        });

        // Центрируем на выбранном
        if (selectedStoreId !== null && mapRef.current) {
            const store = stores.find(s => s.id === selectedStoreId);
            const lat = parseFloat(store?.latitude ?? '');
            const lng = parseFloat(store?.longitude ?? '');
            if (!isNaN(lat) && !isNaN(lng)) {
                mapRef.current.panTo([lat, lng], { flying: true });
            }
        }
    }, [selectedStoreId, stores]);

    return <div ref={containerRef} style={{ width: '100%', height: '100%' }} />;
};

interface CartItem {
    id: number;
    name: string;
    price: string;
    quantity: number;
    image?: string;
}

interface CheckoutModalProps {
    isOpen: boolean;
    onClose: () => void;
    items: CartItem[];
    onSubmit?: (orderData: any) => void | Promise<void>;
}

type DeliveryMode = 'delivery' | 'pickup';

const CheckoutModal: React.FC<CheckoutModalProps> = ({
    isOpen,
    onClose,
    items,
    onSubmit,
}) => {
    const { user } = useAuth();
    const { addresses } = useAddresses();
    const { selectedCityId, selectedStoreId, setSelectedStoreId: setAppStoreId } = useCity();
    const { stores, loading: storesLoading } = useStores({ city_id: selectedCityId || undefined });

    // Выбранный магазин: по selectedStoreId или первый в городе
    const activeStore = stores.find(s => s.id === selectedStoreId) ?? stores[0] ?? null;
    const { store: storeDetail } = useStore(activeStore?.id ?? null);

    const storeInfo = {
        legalName: storeDetail?.legal_info?.legal_name || null,
        inn: storeDetail?.legal_info?.inn || null,
        ogrn: storeDetail?.legal_info?.ogrn || null,
        email: storeDetail?.email || null,
        phone: storeDetail?.phone || null,
    };

    const [showMap, setShowMap] = useState(false);
    const [mapReady, setMapReady] = useState(false);
    const [deliveryMode, setDeliveryMode] = useState<DeliveryMode>('delivery');
    const [promoCode, setPromoCode] = useState('');
    const [discount, setDiscount] = useState(0);
    const [deliveryCost, setDeliveryCost] = useState(0);
    const [deliveryPeriods, setDeliveryPeriods] = useState<DeliveryPeriod[]>([]);
    const [promoCodeApplied, setPromoCodeApplied] = useState(false);
    const [promoCodeError, setPromoCodeError] = useState<string | null>(null);
    const [isValidatingPromo, setIsValidatingPromo] = useState(false);
    const [consentChecked, setConsentChecked] = useState(false);
    const [isPrivacyPolicyOpen, setIsPrivacyPolicyOpen] = useState(false);
    const [isCookiePolicyOpen, setIsCookiePolicyOpen] = useState(false);
    const [isDataProcessingConsentOpen, setIsDataProcessingConsentOpen] = useState(false);

    // Данные заказчика
    const [customerData, setCustomerData] = useState({
        name: '',
        phone: '',
        email: '',
    });

    // Данные получателя
    const [recipientData, setRecipientData] = useState({
        name: '',
        phone: '',
        social_link: '',
        address: '',
        delivery_date: '',
        delivery_time: '',
        latitude: null as number | null,
        longitude: null as number | null,
    });

    const [comment, setComment] = useState('');
    const [isAnonymous, setIsAnonymous] = useState(false);
    const [clarifyWithRecipient, setClarifyWithRecipient] = useState(false);
    const [isClosing, setIsClosing] = useState(false);
    const [validationErrors, setValidationErrors] = useState<{[key: string]: boolean}>({});
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [isCalculatingDelivery, setIsCalculatingDelivery] = useState(false);
    const [deliveryZoneId, setDeliveryZoneId] = useState<number | null>(null);
    const [deliveryMessage, setDeliveryMessage] = useState<string | null>(null);

    // Расчет итоговой суммы
    const subtotal = items.reduce((sum, item) => sum + parseFloat(item.price) * item.quantity, 0);
    const total = subtotal + (deliveryMode === 'delivery' ? deliveryCost : 0) - discount;

    // Блокировка скролла при открытом модальном окне
    useEffect(() => {
        if (isOpen) {
            // Сохраняем текущую позицию скролла
            const scrollY = window.scrollY;
            document.body.style.position = 'fixed';
            document.body.style.top = `-${scrollY}px`;
            document.body.style.width = '100%';
        } else {
            // Сбрасываем состояние карты при закрытии
            setShowMap(false);
            setMapReady(false);
            // Восстанавливаем скролл при закрытии
            const scrollY = document.body.style.top;
            document.body.style.position = '';
            document.body.style.top = '';
            document.body.style.width = '';
            window.scrollTo(0, parseInt(scrollY || '0') * -1);
        }

        return () => {
            // Очистка при размонтировании
            document.body.style.position = '';
            document.body.style.top = '';
            document.body.style.width = '';
        };
    }, [isOpen]);

    // Подтягиваем данные авторизованного пользователя
    useEffect(() => {
        if (user) {
            setCustomerData({
                name: user.name || '',
                phone: user.phone || '',
                email: user.email || '',
            });
        }
    }, [user]);

    // Сегодняшняя дата в формате YYYY-MM-DD (для атрибута min)
    const todayDate = new Date().toISOString().split('T')[0];

    // Загружаем периоды доставки когда выбрана дата
    useEffect(() => {
        const loadDeliveryPeriods = async () => {
            // Загружаем только если модал открыт, магазины загружены и дата выбрана
            if (!isOpen || storesLoading || !recipientData.delivery_date) {
                setDeliveryPeriods([]);
                return;
            }

            if (activeStore) {
                try {
                    const periods = await storeService.getDeliveryPeriods(
                        activeStore.id,
                        recipientData.delivery_date,
                    );
                    setDeliveryPeriods(periods);
                } catch (error) {
                    console.error('Ошибка загрузки периодов доставки:', error);
                    setDeliveryPeriods([]);
                }
            } else {
                setDeliveryPeriods([]);
            }
        };

        loadDeliveryPeriods();
    }, [activeStore, selectedCityId, isOpen, storesLoading, recipientData.delivery_date]);

    // Расчет стоимости доставки при изменении координат
    useEffect(() => {
        // Пропускаем расчет если:
        // - режим самовывоза
        // - адрес "Уточнить у получателя"
        // - нет координат
        // - нет магазинов
        if (
            deliveryMode !== 'delivery' ||
            clarifyWithRecipient ||
            !recipientData.latitude ||
            !recipientData.longitude ||
            !activeStore
        ) {
            return;
        }

        // Debounce: ждем 1 секунду после изменения координат
        const timeoutId = setTimeout(async () => {
            setIsCalculatingDelivery(true);
            setDeliveryMessage(null);

            try {
                const response = await orderService.calculateDelivery({
                    store_id: activeStore.id,
                    latitude: recipientData.latitude,
                    longitude: recipientData.longitude,
                    subtotal: subtotal,
                    delivery_time: recipientData.delivery_time || undefined,
                });

                if (response.success && response.data) {
                    setDeliveryCost(response.data.delivery_cost);
                    setDeliveryZoneId(response.data.zone_id);
                    setDeliveryMessage(response.data.message);
                } else {
                    // Адрес вне зон доставки
                    setDeliveryCost(0);
                    setDeliveryZoneId(null);
                    setDeliveryMessage(response.message || 'Адрес находится вне зон доставки');
                }
            } catch (error: any) {
                setDeliveryCost(0);
                setDeliveryZoneId(null);

                // Обрабатываем разные типы ошибок
                if (error.response?.status === 404) {
                    setDeliveryMessage('Адрес находится вне зон доставки');
                } else if (error.response?.data?.message) {
                    setDeliveryMessage(error.response.data.message);
                } else {
                    setDeliveryMessage('Не удалось рассчитать стоимость доставки');
                }
            } finally {
                setIsCalculatingDelivery(false);
            }
        }, 1000);

        return () => clearTimeout(timeoutId);
    }, [
        recipientData.latitude,
        recipientData.longitude,
        recipientData.delivery_time,
        deliveryMode,
        clarifyWithRecipient,
        activeStore,
        subtotal,
    ]);

    const handleCustomerChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const { name, value } = e.target;
        setCustomerData({
            ...customerData,
            [name]: value,
        });

        // Очищаем ошибку для этого поля
        if (name === 'name' && validationErrors['customer_name']) {
            setValidationErrors({ ...validationErrors, customer_name: false });
        }
        if (name === 'phone' && validationErrors['customer_phone']) {
            setValidationErrors({ ...validationErrors, customer_phone: false });
        }
        if (name === 'email' && validationErrors['customer_email']) {
            setValidationErrors({ ...validationErrors, customer_email: false });
        }
    };

    // Обработчик для поля имени - блокирует спецсимволы и цифры
    const handleNameChange = (e: React.ChangeEvent<HTMLInputElement>, type: 'customer' | 'recipient') => {
        // Разрешаем только буквы (кириллица и латиница), пробелы и дефис
        const filtered = e.target.value.replace(/[^a-zA-Zа-яА-ЯёЁ\s\-]/g, '');

        if (type === 'customer') {
            setCustomerData({ ...customerData, name: filtered });
            if (validationErrors['customer_name']) {
                setValidationErrors({ ...validationErrors, customer_name: false });
            }
        } else {
            setRecipientData({ ...recipientData, name: filtered });
        }
    };

    const handleRecipientChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const { name, value } = e.target;

        // При смене даты сбрасываем выбранный период времени
        if (name === 'delivery_date') {
            setRecipientData({
                ...recipientData,
                delivery_date: value,
                delivery_time: '',
            });
            const errorKey = deliveryMode === 'delivery' ? 'recipient_delivery_date' : 'pickup_date';
            if (validationErrors[errorKey]) {
                setValidationErrors({ ...validationErrors, [errorKey]: false });
            }
            return;
        }

        setRecipientData({
            ...recipientData,
            [name]: value,
        });
    };

    const handleApplyPromo = async () => {
        if (!promoCode.trim()) {
            setPromoCodeError('Введите промокод');
            return;
        }

        setIsValidatingPromo(true);
        setPromoCodeError(null);

        try {
            const phone = user?.phone || customerData.phone || undefined;
            const response = await orderService.validatePromoCode({
                code: promoCode,
                items: items.map(item => ({
                    product_id: item.id,
                    quantity: item.quantity,
                })),
                customer_phone: phone && phone !== '+7' ? phone : undefined,
            });

            if (response.valid && response.calculation) {
                setDiscount(response.calculation.discount);
                setPromoCodeApplied(true);
                setPromoCodeError(null);
            } else {
                setDiscount(0);
                setPromoCodeApplied(false);
                setPromoCodeError(response.message || 'Промокод недействителен');
            }
        } catch (error: any) {
            setDiscount(0);
            setPromoCodeApplied(false);
            setPromoCodeError(error.message || 'Ошибка при проверке промокода');
        } finally {
            setIsValidatingPromo(false);
        }
    };

    const handleRemovePromo = () => {
        setPromoCode('');
        setDiscount(0);
        setPromoCodeApplied(false);
        setPromoCodeError(null);
    };

    const validateForm = (): boolean => {
        const errors: {[key: string]: boolean} = {};

        // Валидация заказчика
        if (!customerData.name.trim()) {
            errors['customer_name'] = true;
        }
        if (!customerData.phone.trim() || customerData.phone === '+7') {
            errors['customer_phone'] = true;
        }
        if (!customerData.email.trim()) {
            errors['customer_email'] = true;
        }

        if (deliveryMode === 'delivery') {
            // Валидация получателя для доставки
            if (!recipientData.address.trim()) {
                errors['recipient_address'] = true;
            }
            // Проверяем координаты только если адрес не "Уточнить у получателя"
            if (!clarifyWithRecipient && (!recipientData.latitude || !recipientData.longitude)) {
                errors['recipient_address'] = true;
                alert('Пожалуйста, выберите адрес из выпадающего списка подсказок, чтобы система могла определить координаты для расчета доставки');
            }
            if (!recipientData.delivery_date) {
                errors['recipient_delivery_date'] = true;
            }
            if (!recipientData.delivery_time) {
                errors['recipient_delivery_time'] = true;
            }
        } else {
            // Валидация для самовывоза
            if (!recipientData.delivery_date) {
                errors['pickup_date'] = true;
            }
            if (!recipientData.delivery_time) {
                errors['pickup_time'] = true;
            }
        }

        setValidationErrors(errors);
        return Object.keys(errors).length === 0;
    };

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();

        if (!validateForm()) {
            return;
        }

        if (isSubmitting) return;

        if (onSubmit) {
            const orderData: any = {
                deliveryType: deliveryMode,
                address: clarifyWithRecipient ? 'Уточнить у получателя' : recipientData.address,
                recipientName: recipientData.name,
                recipientPhone: recipientData.phone,
                deliveryDate: recipientData.delivery_date,
                deliveryTime: recipientData.delivery_time,
                paymentType: 'online',
                isAnonymous: isAnonymous,
                comment: comment,
                latitude: clarifyWithRecipient ? null : recipientData.latitude,
                longitude: clarifyWithRecipient ? null : recipientData.longitude,
                promoCode: promoCode,
                cityId: selectedCityId,
                storeId: activeStore?.id,
            };

            // Если пользователь не авторизован — добавляем данные заказчика
            if (!user) {
                orderData.customerName = customerData.name;
                orderData.customerPhone = customerData.phone;
                orderData.customerEmail = customerData.email;
            }

            setIsSubmitting(true);
            try {
                await onSubmit(orderData);
            } catch (error) {
                setIsSubmitting(false);
            }
        }
    };

    // Форматирование телефона с маской +7(999)999-99-99
    const formatPhone = (value: string) => {
        // Удаляем все нецифровые символы
        const cleaned = value.replace(/\D/g, '');

        // Если пусто, возвращаем +7
        if (cleaned.length === 0) {
            return '+7';
        }

        // Убираем первую 7 или 8, если она есть
        const withoutCountryCode = cleaned.startsWith('7') || cleaned.startsWith('8')
            ? cleaned.substring(1)
            : cleaned;

        // Ограничиваем до 10 цифр
        const limited = withoutCountryCode.substring(0, 10);

        // Форматируем
        let formatted = '+7';
        if (limited.length > 0) {
            formatted += `(${limited.substring(0, 3)}`;
        }
        if (limited.length >= 4) {
            formatted += `)${limited.substring(3, 6)}`;
        }
        if (limited.length >= 7) {
            formatted += `-${limited.substring(6, 8)}`;
        }
        if (limited.length >= 9) {
            formatted += `-${limited.substring(8, 10)}`;
        }

        return formatted;
    };

    const handlePhoneChange = (e: React.ChangeEvent<HTMLInputElement>, type: 'customer' | 'recipient') => {
        const formatted = formatPhone(e.target.value);
        if (type === 'customer') {
            setCustomerData({ ...customerData, phone: formatted });
        } else {
            setRecipientData({ ...recipientData, phone: formatted });
        }
    };

    const handleToggleClarify = () => {
        if (!clarifyWithRecipient) {
            // Активируем toggle - заполняем адрес и блокируем
            setRecipientData({
                ...recipientData,
                address: 'Уточнить у получателя',
                latitude: null,
                longitude: null
            });
            setClarifyWithRecipient(true);
            // Сбрасываем стоимость доставки
            setDeliveryCost(0);
            setDeliveryZoneId(null);
            setDeliveryMessage(null);
            // Очищаем ошибку адреса
            if (validationErrors['recipient_address']) {
                setValidationErrors({ ...validationErrors, recipient_address: false });
            }
        } else {
            // Деактивируем toggle - очищаем адрес и разблокируем
            setRecipientData({
                ...recipientData,
                address: '',
                latitude: null,
                longitude: null
            });
            setClarifyWithRecipient(false);
            // Сбрасываем стоимость доставки
            setDeliveryCost(0);
            setDeliveryZoneId(null);
            setDeliveryMessage(null);
        }
    };

    const handleClose = () => {
        setIsClosing(true);
        setTimeout(() => {
            setIsClosing(false);
            onClose();
        }, 300); // Длительность анимации
    };

    if (!isOpen && !isClosing) return null;

    return (
        <div className={`checkout-modal-overlay ${isClosing ? 'closing' : ''}`} onClick={handleClose}>
            <div className={`checkout-modal-container ${isClosing ? 'closing' : ''}`} onClick={(e) => e.stopPropagation()}>
                {/* Заголовок и кнопка закрыть */}
                <div className="checkout-modal-header">
                    <h2 className="checkout-modal-title">Заказ</h2>
                    <button onClick={handleClose} className="btn-circle-35 bg-white">
                        <svg width="8" height="8" viewBox="0 0 8 8" fill="none">
                            <path d="M1 1L7 7M1 7L7 1" stroke="#737373" strokeWidth="1.5" strokeLinecap="round"/>
                        </svg>
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="checkout-modal-content">
                    <div className="checkout-modal-columns">
                        {/* Левая колонка */}
                        <div className="checkout-modal-column-left">
                            {/* Переключатель режима доставки */}
                            <div className="checkout-delivery-toggle">
                                <button
                                    type="button"
                                    className={`checkout-delivery-toggle-btn ${deliveryMode === 'delivery' ? 'active' : ''}`}
                                    onClick={() => {
                                        setDeliveryMode('delivery');
                                    }}
                                >
                                    С доставкой
                                </button>
                                <button
                                    type="button"
                                    className={`checkout-delivery-toggle-btn ${deliveryMode === 'pickup' ? 'active' : ''}`}
                                    onClick={() => {
                                        setDeliveryMode('pickup');
                                        // Сбрасываем стоимость доставки при переключении на самовывоз
                                        setDeliveryCost(0);
                                        setDeliveryZoneId(null);
                                        setDeliveryMessage(null);
                                    }}
                                >
                                    Самовывоз
                                </button>
                            </div>

                            {deliveryMode === 'delivery' ? (
                                <>
                                {/* Блок 1: Заказчик */}
                                <CollapsibleBlock title="Заказчик" defaultOpen={!user}>
                                    <div className="checkout-form-fields">
                                        <div className="checkout-form-group">
                                            <label className="checkout-form-label">Имя <span className="required-asterisk">*</span></label>
                                            <input
                                                type="text"
                                                name="name"
                                                value={customerData.name}
                                                onChange={(e) => handleNameChange(e, 'customer')}
                                                className={`checkout-form-input ${validationErrors['customer_name'] ? 'error' : ''}`}
                                                placeholder="Введите имя"
                                                required
                                            />
                                        </div>
                                        <div className="checkout-form-group">
                                            <label className="checkout-form-label">Телефон <span className="required-asterisk">*</span></label>
                                            <input
                                                type="tel"
                                                name="phone"
                                                value={customerData.phone}
                                                onChange={(e) => handlePhoneChange(e, 'customer')}
                                                className={`checkout-form-input ${validationErrors['customer_phone'] ? 'error' : ''}`}
                                                placeholder="+7(999)999-99-99"
                                                required
                                            />
                                        </div>
                                        <div className="checkout-form-group">
                                            <label className="checkout-form-label">Email <span className="required-asterisk">*</span></label>
                                            <input
                                                type="email"
                                                name="email"
                                                value={customerData.email}
                                                onChange={handleCustomerChange}
                                                className={`checkout-form-input ${validationErrors['customer_email'] ? 'error' : ''}`}
                                                placeholder="example@mail.com"
                                                required
                                            />
                                        </div>
                                        <div className="checkout-form-group">
                                            <label className="checkout-checkbox-label">
                                                <input
                                                    type="checkbox"
                                                    checked={isAnonymous}
                                                    onChange={(e) => setIsAnonymous(e.target.checked)}
                                                    className="checkout-checkbox"
                                                />
                                                <span>Анонимный заказ</span>
                                            </label>
                                            <p className="checkout-checkbox-hint">Не говорить получателю от кого заказ</p>
                                        </div>
                                    </div>
                                </CollapsibleBlock>

                                {/* Блок 2: Получатель */}
                                <CollapsibleBlock title="Получатель">
                                    <div className="checkout-form-fields">
                                        <div className="checkout-form-group">
                                            <label className="checkout-form-label">Имя</label>
                                            <input
                                                type="text"
                                                name="name"
                                                value={recipientData.name}
                                                onChange={(e) => handleNameChange(e, 'recipient')}
                                                className="checkout-form-input"
                                                placeholder="Введите имя"
                                            />
                                        </div>
                                        <div className="checkout-form-group">
                                            <label className="checkout-form-label">Телефон</label>
                                            <input
                                                type="tel"
                                                name="phone"
                                                value={recipientData.phone}
                                                onChange={(e) => handlePhoneChange(e, 'recipient')}
                                                className="checkout-form-input"
                                                placeholder="+7(999)999-99-99"
                                            />
                                        </div>
                                        <div className="checkout-form-group">
                                            <label className="checkout-form-label">Ссылка на соц сеть</label>
                                            <input
                                                type="text"
                                                name="social_link"
                                                value={recipientData.social_link}
                                                onChange={handleRecipientChange}
                                                className="checkout-form-input"
                                                placeholder="https://..."
                                            />
                                        </div>
                                        <div className="checkout-form-group checkout-address-group">
                                            <label className="checkout-form-label">Адрес <span className="required-asterisk">*</span></label>
                                            <AddressAutocomplete
                                                value={recipientData.address}
                                                onChange={(value) => {
                                                    setRecipientData(prev => ({ ...prev, address: value }));
                                                    if (validationErrors['recipient_address']) {
                                                        setValidationErrors({ ...validationErrors, recipient_address: false });
                                                    }
                                                }}
                                                onCoordinatesChange={(latitude, longitude) => {
                                                    setRecipientData(prev => ({ ...prev, latitude, longitude }));
                                                }}
                                                savedAddresses={addresses}
                                                className={`checkout-form-input ${validationErrors['recipient_address'] ? 'error' : ''}`}
                                                placeholder="Город, улица, дом, кв."
                                                required
                                                disabled={clarifyWithRecipient}
                                            />
                                        </div>
                                        <div className="checkout-toggle-field">
                                            <span className="checkout-toggle-label">Уточнить у получателя</span>
                                            <button
                                                type="button"
                                                className={`checkout-toggle ${clarifyWithRecipient ? 'active' : ''}`}
                                                onClick={handleToggleClarify}
                                            >
                                                <span className="checkout-toggle-circle"></span>
                                            </button>
                                        </div>
                                        <div className="checkout-form-row">
                                            <div className="checkout-form-group">
                                                <label className="checkout-form-label">Дата доставки <span className="required-asterisk">*</span></label>
                                                <input
                                                    type="date"
                                                    name="delivery_date"
                                                    value={recipientData.delivery_date}
                                                    onChange={handleRecipientChange}
                                                    min={todayDate}
                                                    className={`checkout-form-input ${validationErrors['recipient_delivery_date'] ? 'error' : ''}`}
                                                    required
                                                />
                                            </div>
                                            <div className="checkout-form-group">
                                                <label className="checkout-form-label">
                                                    Время доставки <span className="required-asterisk">*</span>
                                                </label>
                                                <select
                                                    name="delivery_time"
                                                    value={recipientData.delivery_time}
                                                    onChange={(e) => {
                                                        setRecipientData({ ...recipientData, delivery_time: e.target.value });
                                                        if (validationErrors['recipient_delivery_time']) {
                                                            setValidationErrors({ ...validationErrors, recipient_delivery_time: false });
                                                        }
                                                    }}
                                                    disabled={!recipientData.delivery_date}
                                                    className={`checkout-form-input checkout-delivery-time-input ${validationErrors['recipient_delivery_time'] ? 'error' : ''}`}
                                                >
                                                    <option value="">
                                                        {!recipientData.delivery_date
                                                            ? 'Выберите дату'
                                                            : deliveryPeriods.length === 0
                                                                ? 'Нет доступных периодов'
                                                                : '--:--'}
                                                    </option>
                                                    {deliveryPeriods.map((period) => (
                                                        <option key={period.id} value={period.time_range}>
                                                            {period.time_range}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </CollapsibleBlock>

                                </>
                            ) : (
                                <>
                                {/* Блок 1: Адрес магазина */}
                                <div className="white-block checkout-store-block">
                                    <div className="checkout-store-header">
                                        <span className="checkout-store-title">
                                            {stores.length > 1 ? 'Выберите магазин' : 'Адрес магазина'}
                                        </span>
                                        <button
                                            type="button"
                                            className="checkout-show-map-link"
                                            onClick={() => {
                                                const next = !showMap;
                                                setShowMap(next);
                                                if (next) {
                                                    setTimeout(() => setMapReady(true), 320);
                                                } else {
                                                    setMapReady(false);
                                                }
                                            }}
                                        >
                                            {showMap ? 'Скрыть карту' : 'Показать на карте'}
                                        </button>
                                    </div>
                                    <div className="checkout-store-info">
                                        <div className={`checkout-store-map ${showMap ? 'expanded' : ''}`}>
                                            {mapReady && stores.length > 0 && (
                                                <CheckoutStoreMap
                                                    stores={stores}
                                                    selectedStoreId={activeStore?.id ?? null}
                                                    onStoreSelect={stores.length > 1 ? (storeId) => setAppStoreId(storeId) : undefined}
                                                />
                                            )}
                                        </div>

                                        {stores.length > 1 ? (
                                            /* Несколько магазинов — список кнопками */
                                            <div className="dp-stores-block">
                                                {stores.map(store => (
                                                    <button
                                                        key={store.id}
                                                        type="button"
                                                        className={`dp-store-item ${activeStore?.id === store.id ? 'active' : ''}`}
                                                        onClick={() => setAppStoreId(store.id)}
                                                    >
                                                        <div className="dp-store-item-info">
                                                            <div className="dp-store-address">{store.address}</div>
                                                            {store.working_hours && (
                                                                <div className="dp-store-hours">{store.working_hours}</div>
                                                            )}
                                                        </div>
                                                        {activeStore?.id === store.id && (
                                                            <div className="dp-store-check">
                                                                <svg width="10" height="8" viewBox="0 0 10 8" fill="none">
                                                                    <path d="M1 4L3.5 6.5L9 1" stroke="white" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"/>
                                                                </svg>
                                                            </div>
                                                        )}
                                                    </button>
                                                ))}
                                            </div>
                                        ) : (
                                            /* Один магазин — адрес как раньше */
                                            <div className="checkout-store-address">
                                                <svg width="11" height="14" className="checkout-store-icon" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M5.5 0C2.46747 0 5.59926e-05 2.5123 5.59926e-05 5.5965C-0.0198813 10.108 5.291 13.8488 5.5 14C5.5 14 11.0199 10.108 10.9999 5.6C10.9999 2.5123 8.53253 0 5.5 0ZM5.5 8.4C3.98064 8.4 2.75003 7.147 2.75003 5.6C2.75003 4.053 3.98064 2.8 5.5 2.8C7.01936 2.8 8.24997 4.053 8.24997 5.6C8.24997 7.147 7.01936 8.4 5.5 8.4Z" fill="#CF0025"/>
                                                </svg>
                                                <div className="checkout-store-details">
                                                    <div className="checkout-store-city">{activeStore?.city?.name ?? 'Город'}</div>
                                                    <div className="checkout-store-street">{activeStore?.address ?? 'Адрес магазина'}</div>
                                                    {activeStore?.working_hours && (
                                                        <div className="checkout-store-hours">{activeStore.working_hours}</div>
                                                    )}
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                </div>

                                {/* Блок 2: Параметры заказа */}
                                <CollapsibleBlock title="Параметры заказа" defaultOpen={true}>
                                    <div className="checkout-form-fields">
                                        <div className="checkout-form-row">
                                            <div className="checkout-form-group">
                                                <label className="checkout-form-label">Когда заберу <span className="required-asterisk">*</span></label>
                                                <input
                                                    type="date"
                                                    name="delivery_date"
                                                    value={recipientData.delivery_date}
                                                    onChange={handleRecipientChange}
                                                    min={todayDate}
                                                    onFocus={(e) => e.target.setSelectionRange(0, 0)}
                                                    className={`checkout-form-input ${validationErrors['pickup_date'] ? 'error' : ''}`}
                                                    required
                                                />
                                            </div>
                                            <div className="checkout-form-group">
                                                <label className="checkout-form-label">
                                                    Во сколько заберу <span className="required-asterisk">*</span>
                                                </label>
                                                <select
                                                    name="pickup_time"
                                                    value={recipientData.delivery_time}
                                                    onChange={(e) => {
                                                        setRecipientData({ ...recipientData, delivery_time: e.target.value });
                                                        if (validationErrors['pickup_time']) {
                                                            setValidationErrors({ ...validationErrors, pickup_time: false });
                                                        }
                                                    }}
                                                    disabled={!recipientData.delivery_date}
                                                    className={`checkout-form-input checkout-delivery-time-input ${validationErrors['pickup_time'] ? 'error' : ''}`}
                                                >
                                                    <option value="">
                                                        {!recipientData.delivery_date
                                                            ? 'Выберите дату'
                                                            : deliveryPeriods.length === 0
                                                                ? 'Нет доступных периодов'
                                                                : '--:--'}
                                                    </option>
                                                    {deliveryPeriods.map((period) => (
                                                        <option key={period.id} value={period.time_range}>
                                                            {period.time_range}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </CollapsibleBlock>

                                {/* Блок 3: Заказчик */}
                                <CollapsibleBlock title="Заказчик" defaultOpen={!user}>
                                    <div className="checkout-form-fields">
                                        <div className="checkout-form-group">
                                            <label className="checkout-form-label">Имя <span className="required-asterisk">*</span></label>
                                            <input
                                                type="text"
                                                name="name"
                                                value={customerData.name}
                                                onChange={(e) => handleNameChange(e, 'customer')}
                                                className={`checkout-form-input ${validationErrors['customer_name'] ? 'error' : ''}`}
                                                placeholder="Ваше имя"
                                                required
                                            />
                                        </div>
                                        <div className="checkout-form-group">
                                            <label className="checkout-form-label">Телефон <span className="required-asterisk">*</span></label>
                                            <input
                                                type="tel"
                                                name="phone"
                                                value={customerData.phone}
                                                onChange={(e) => handlePhoneChange(e, 'customer')}
                                                className={`checkout-form-input ${validationErrors['customer_phone'] ? 'error' : ''}`}
                                                placeholder="+7(999)999-99-99"
                                                required
                                            />
                                        </div>
                                        <div className="checkout-form-group">
                                            <label className="checkout-form-label">Email <span className="required-asterisk">*</span></label>
                                            <input
                                                type="email"
                                                name="email"
                                                value={customerData.email}
                                                onChange={handleCustomerChange}
                                                className={`checkout-form-input ${validationErrors['customer_email'] ? 'error' : ''}`}
                                                placeholder="example@mail.com"
                                                required
                                            />
                                        </div>
                                    </div>
                                </CollapsibleBlock>


                                </>
                            )}
                        </div>

                        {/* Правая колонка */}
                        <div className="checkout-modal-column-right">
                            {/* Блок 1: Комментарий к заказу */}
                            <CollapsibleBlock title="Комментарий к заказу" defaultOpen={true}>
                                    <textarea
                                        value={comment}
                                        onChange={(e) => setComment(e.target.value)}
                                        className="checkout-form-textarea checkout-comment-full"
                                        placeholder="Добавить комментарий к заказу..."
                                        rows={3}
                                    />
                            </CollapsibleBlock>

                                {/* Блок 2: Промокод */}
                                <div className="white-block">
                                    <div className="checkout-promo">
                                        <input
                                            type="text"
                                            value={promoCode}
                                            onChange={(e) => {
                                                setPromoCode(e.target.value);
                                                setPromoCodeError(null);
                                                if (promoCodeApplied) {
                                                    setPromoCodeApplied(false);
                                                    setDiscount(0);
                                                }
                                            }}
                                            className="checkout-promo-input"
                                            placeholder="Введите промокод"
                                            disabled={isValidatingPromo}
                                        />
                                        {!promoCodeApplied ? (
                                            <button
                                                type="button"
                                                onClick={handleApplyPromo}
                                                className="checkout-promo-button"
                                                disabled={isValidatingPromo || !promoCode.trim()}
                                            >
                                                {isValidatingPromo ? 'Проверка...' : 'Применить'}
                                            </button>
                                        ) : (
                                            <button
                                                type="button"
                                                onClick={handleRemovePromo}
                                                className="checkout-promo-button checkout-promo-button-remove"
                                            >
                                                Удалить
                                            </button>
                                        )}
                                    </div>
                                    {promoCodeError && (
                                        <div className="checkout-promo-error">
                                            {promoCodeError}
                                        </div>
                                    )}
                                    {promoCodeApplied && discount > 0 && (
                                        <div className="checkout-promo-success">
                                            Промокод применен! Скидка: {discount.toLocaleString('ru-RU')} ₽
                                        </div>
                                    )}
                                </div>

                                {/* Блок: Согласие на обработку данных */}
                                <div className="white-block">
                                    <label className="auth-form-consent-label">
                                        <input
                                            type="checkbox"
                                            checked={consentChecked}
                                            onChange={(e) => setConsentChecked(e.target.checked)}
                                            className="checkout-checkbox"
                                        />
                                        <span className="auth-form-consent-text">
                                            Я соглашаюсь с{' '}
                                            <button type="button" className="cookie-consent-link" onClick={() => setIsDataProcessingConsentOpen(true)}>обработкой персональных данных</button>,{' '}
                                            <button type="button" className="cookie-consent-link" onClick={() => setIsPrivacyPolicyOpen(true)}>политикой конфиденциальности</button>{' '}и{' '}
                                            <button type="button" className="cookie-consent-link" onClick={() => setIsCookiePolicyOpen(true)}>политикой использования файлов cookie</button>
                                        </span>
                                    </label>
                                </div>

                                {/* Блок 3: Подытоги и кнопка (прижаты к низу) */}
                                <div className="checkout-summary-bottom">
                                    <div className="checkout-totals">
                                        {deliveryMode === 'delivery' && (
                                            <>
                                                <div className="checkout-total-row">
                                                    <span>Доставка:</span>
                                                    <span>
                                                        {isCalculatingDelivery ? (
                                                            <span style={{ color: '#999' }}>Расчет...</span>
                                                        ) : (
                                                            `${deliveryCost.toLocaleString('ru-RU')} ₽`
                                                        )}
                                                    </span>
                                                </div>
                                                {deliveryMessage && !isCalculatingDelivery && (
                                                    <div className="checkout-delivery-message" style={{
                                                        fontSize: '12px',
                                                        color: deliveryZoneId ? '#666' : '#e74c3c',
                                                        marginTop: '4px',
                                                        marginBottom: '8px'
                                                    }}>
                                                        {deliveryMessage}
                                                    </div>
                                                )}
                                            </>
                                        )}
                                        {discount > 0 && (
                                            <div className="checkout-total-row">
                                                <span>Скидка:</span>
                                                <span>-{discount.toLocaleString('ru-RU')} ₽</span>
                                            </div>
                                        )}
                                        <div className="checkout-total-row checkout-total-final">
                                            <span>Итого:</span>
                                            <span>{total.toLocaleString('ru-RU')} ₽</span>
                                        </div>
                                    </div>

                                    <button type="submit" className="btn-primary" disabled={isSubmitting || !consentChecked}>
                                        {isSubmitting ? (
                                            <span className="checkout-submit-loading">
                                                <svg className="checkout-spinner" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <circle cx="10" cy="10" r="8" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeDasharray="50.26" strokeDashoffset="25.13" />
                                                </svg>
                                                Оформляем...
                                            </span>
                                        ) : (
                                            'Оформить заказ'
                                        )}
                                    </button>
                                </div>
                        </div>
                    </div>
                </form>
            </div>

            {/* Модалки политик */}
            <PrivacyPolicyModal
                isOpen={isPrivacyPolicyOpen}
                onClose={() => setIsPrivacyPolicyOpen(false)}
                storeInfo={storeInfo}
            />
            <CookiePolicyModal
                isOpen={isCookiePolicyOpen}
                onClose={() => setIsCookiePolicyOpen(false)}
                storeInfo={storeInfo}
            />
            <DataProcessingConsentModal
                isOpen={isDataProcessingConsentOpen}
                onClose={() => setIsDataProcessingConsentOpen(false)}
                storeInfo={storeInfo}
            />
        </div>
    );
};

export default CheckoutModal;

