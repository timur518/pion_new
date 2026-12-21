/**
 * CheckoutModal - Модальное окно оформления заказа
 * Размер: 755x650px, прижат к правой части сайта
 */

import React, { useState, useEffect, useRef, useCallback, useMemo, useId } from 'react';
import { useAuth, useAddresses, useCity, useStores, useStore } from '@/hooks';
import { storeService, orderService } from '@/api/services';
import { DeliveryPeriod, Store } from '@/api/types';
import { useSettings } from '@/contexts/SettingsContext';
import { useBonusQuote } from '@/hooks/useBonusQuote';
import type { BonusQuoteRequest } from '@/api/services/bonusService';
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
    const { settings, loading: settingsLoading, error: settingsError } = useSettings();
    const bonusEnabled = !settingsLoading && !settingsError && settings?.bonus_enabled === true;
    const consentId = useId();
    const bonusInputId = useId();
    const [bonusDraft, setBonusDraft] = useState('');
    const [selectedBonus, setSelectedBonus] = useState<{ userId: number; points: number } | null>(null);
    const [bonusInputError, setBonusInputError] = useState<string | null>(null);
    const [bonusRevision, setBonusRevision] = useState(0);
    const { addresses } = useAddresses();
    const { selectedCityId, selectedStoreId, setSelectedStoreId: setAppStoreId } = useCity();
    const { stores, loading: storesLoading } = useStores({ city_id: selectedCityId || undefined });

    // Выбранный магазин: по selectedStoreId или первый в городе
    const activeStore = stores.find(s => s.id === selectedStoreId) ?? stores[0] ?? null;
    const [showMap, setShowMap] = useState(false);
    const [mapReady, setMapReady] = useState(false);
    const pickupDisabled = activeStore?.pickup_disabled === true;
    const [requestedDeliveryMode, setDeliveryMode] = useState<DeliveryMode>('delivery');
    const deliveryMode = pickupDisabled ? 'delivery' : requestedDeliveryMode;
    const [promoCode, setPromoCode] = useState('');
    const [discount, setDiscount] = useState(0);
    const [deliveryCost, setDeliveryCost] = useState(0);
    const [loadedPeriods, setLoadedPeriods] = useState<{ key: string; periods: DeliveryPeriod[] } | null>(null);
    const [periodsRevision, setPeriodsRevision] = useState(0);
    const [addressRevision, setAddressRevision] = useState(0);
    const [showAddressHint, setShowAddressHint] = useState(false);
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
    const [resolvedDeliveryStore, setResolvedDeliveryStore] = useState<{ key: string; id: number } | null>(null);

    useEffect(() => {
        if (pickupDisabled && requestedDeliveryMode === 'pickup') {
            setDeliveryMode('delivery');
            setShowAddressHint(false);
            setRecipientData(prev => ({ ...prev, delivery_time: '' }));
        }
    }, [pickupDisabled, requestedDeliveryMode]);

    const activeStoreId = activeStore?.id ?? null;
    const defaultDeliveryStoreId = stores[0]?.id ?? null;
    const needsDeliveryAddress = deliveryMode === 'delivery' && !clarifyWithRecipient;
    const { address, latitude, longitude, delivery_date: deliveryDate, delivery_time: deliveryTime } = recipientData;
    const quoteKey = needsDeliveryAddress && !storesLoading && defaultDeliveryStoreId !== null && latitude !== null && longitude !== null
        ? JSON.stringify([defaultDeliveryStoreId, selectedCityId, address, latitude, longitude, addressRevision])
        : null;
    const deliveryStoreId = quoteKey && resolvedDeliveryStore?.key === quoteKey ? resolvedDeliveryStore.id : null;
    const waitingForDeliveryStore = needsDeliveryAddress && deliveryStoreId === null;
    const orderStoreId = deliveryMode === 'pickup' ? activeStoreId : defaultDeliveryStoreId;
    const periodsStoreId = needsDeliveryAddress ? deliveryStoreId : orderStoreId;
    const periodsKey = isOpen && !storesLoading && periodsStoreId !== null && deliveryDate
        ? JSON.stringify([deliveryMode, periodsStoreId, deliveryDate, periodsRevision])
        : null;
    const periodsReady = periodsKey !== null && loadedPeriods?.key === periodsKey;
    const deliveryPeriods = periodsReady ? loadedPeriods.periods : [];
    const checkoutStoreId = periodsStoreId ?? orderStoreId;
    const { store: loadedStoreDetail } = useStore(checkoutStoreId);
    const storeDetail = loadedStoreDetail?.id === checkoutStoreId ? loadedStoreDetail : null;

    const storeInfo = {
        legalName: storeDetail?.legal_info?.legal_name || null,
        inn: storeDetail?.legal_info?.inn || null,
        ogrn: storeDetail?.legal_info?.ogrn || null,
        email: storeDetail?.email || null,
        phone: storeDetail?.phone || null,
    };

    const subtotal = items.reduce((sum, item) => sum + parseFloat(item.price) * item.quantity, 0);
    const deliveryReadyForBonus = !needsDeliveryAddress || (!waitingForDeliveryStore && !isCalculatingDelivery);
    const waitingForBonusDelivery = needsDeliveryAddress && quoteKey !== null && !deliveryReadyForBonus &&
        (isCalculatingDelivery || !deliveryMessage);
    const baseQuoteScope = isOpen && bonusEnabled && selectedCityId !== null
        ? JSON.stringify([selectedCityId, user?.id ?? null])
        : null;
    const appliedPromo = promoCodeApplied ? promoCode.trim() : undefined;
    const customerPhone = user?.phone || (customerData.phone.length === 16 ? customerData.phone : undefined);
    const quoteRequest = useMemo<BonusQuoteRequest | null>(() => {
        if (!isOpen || !bonusEnabled || storesLoading || waitingForBonusDelivery || !selectedCityId || !orderStoreId || items.length === 0) return null;

        return {
            city_id: selectedCityId,
            store_id: orderStoreId,
            delivery_type: deliveryReadyForBonus ? deliveryMode : undefined,
            delivery_address: deliveryReadyForBonus && deliveryMode === 'delivery'
                ? (clarifyWithRecipient ? 'Уточнить у получателя' : address) : undefined,
            delivery_latitude: needsDeliveryAddress && deliveryReadyForBonus ? latitude ?? undefined : undefined,
            delivery_longitude: needsDeliveryAddress && deliveryReadyForBonus ? longitude ?? undefined : undefined,
            expected_delivery_store_id: needsDeliveryAddress && deliveryReadyForBonus ? deliveryStoreId ?? undefined : undefined,
            delivery_date: deliveryDate || undefined,
            delivery_time: deliveryTime || undefined,
            customer_phone: customerPhone || undefined,
            promo_code: appliedPromo,
            items: items.map(item => ({ product_id: item.id, quantity: item.quantity })),
        };
    }, [isOpen, bonusEnabled, storesLoading, waitingForBonusDelivery, selectedCityId, orderStoreId, items, deliveryReadyForBonus, deliveryMode,
        clarifyWithRecipient, address, needsDeliveryAddress, latitude, longitude, deliveryStoreId,
        deliveryDate, deliveryTime, customerPhone, appliedPromo, user?.id, bonusRevision]);

    const { quote: baseQuote, error: baseQuoteError, loading: isQuotingBase, lastQuote: lastBaseQuote } =
        useBonusQuote(quoteRequest, baseQuoteScope);
    const visibleBaseQuote = baseQuote ?? lastBaseQuote;
    const visibleBaseBonus = visibleBaseQuote?.enabled ? visibleBaseQuote : null;
    const isUpdatingBase = isQuotingBase || waitingForBonusDelivery;
    const visibleMaximumPoints = (deliveryReadyForBonus || waitingForBonusDelivery) && !baseQuoteError
        ? visibleBaseBonus?.maximum_spend_points ?? 0
        : 0;
    const baseBonus = baseQuote?.enabled ? baseQuote : null;
    const bonusPoints = bonusEnabled && selectedBonus && selectedBonus.userId === user?.id ? selectedBonus.points : 0;
    const minimumPoints = Math.max(1, baseBonus?.minimum_spend_points ?? 1);
    const maximumPoints = deliveryReadyForBonus ? baseBonus?.maximum_spend_points ?? 0 : 0;
    const spendQuoteRequest = useMemo(() => {
        if (!quoteRequest || !baseBonus || bonusPoints < minimumPoints || bonusPoints > maximumPoints) return null;

        return { ...quoteRequest, bonus_points: bonusPoints };
    }, [quoteRequest, baseBonus, bonusPoints, minimumPoints, maximumPoints]);

    const spendQuoteScope = baseQuoteScope !== null && bonusPoints > 0 ? JSON.stringify([baseQuoteScope, bonusPoints]) : null;
    const { quote: spendQuote, error: spendQuoteError, loading: isQuotingSpend, lastQuote: lastSpendQuote } =
        useBonusQuote(spendQuoteRequest, spendQuoteScope);
    const confirmedSpend = spendQuote?.enabled && spendQuote.spent_points === bonusPoints ? spendQuote : null;
    const visibleSpend = confirmedSpend ?? (
        visibleBaseBonus && !spendQuoteError && (isUpdatingBase || isQuotingSpend) && lastSpendQuote?.enabled
            ? lastSpendQuote : null
    );
    const activeBonusQuote = bonusPoints > 0 ? visibleSpend : visibleBaseBonus;
    const earnedPoints = baseQuoteError ? 0 : activeBonusQuote?.earned_points ?? 0;
    const canShowSpend = Boolean(user && visibleBaseBonus &&
        ((visibleBaseBonus.balance ?? 0) > visibleBaseBonus.minimum_spend_points || bonusPoints > 0));
    const formatPoints = (points: number) => points.toLocaleString('ru-RU');
    const unavailableReason = !deliveryReadyForBonus && !waitingForBonusDelivery
        ? 'ⓘ Сначала выберите адрес доставки'
        : baseBonus?.spending_unavailable_reason;
    const invalidSelection = bonusPoints > 0 && (baseBonus || baseQuoteError) && !confirmedSpend && !isUpdatingBase && !isQuotingSpend
        ? (baseQuoteError || spendQuoteError || unavailableReason || (bonusPoints < minimumPoints
            ? `Минимум для списания — ${formatPoints(minimumPoints)} Б.`
            : `Для этого заказа доступно до ${formatPoints(maximumPoints)} Б. Измените сумму или отмените списание.`))
        : null;
    const showSpend = canShowSpend || Boolean(user && bonusPoints > 0 && visibleBaseQuote?.enabled !== false);
    const bonusBlocksSubmit = bonusPoints > 0 && !confirmedSpend;
    const total = (deliveryReadyForBonus || waitingForBonusDelivery) && !baseQuoteError && activeBonusQuote
        ? activeBonusQuote.total_kopecks / 100
        : subtotal + (deliveryMode === 'delivery' ? deliveryCost : 0) - discount;

    const clearBonusSpend = () => {
        setSelectedBonus(null);
        setBonusDraft('');
        setBonusInputError(null);
    };

    useEffect(() => {
        if (!isOpen || !bonusEnabled || !user?.id || baseQuote?.enabled === false || spendQuote?.enabled === false) {
            clearBonusSpend();
        }
    }, [isOpen, bonusEnabled, user?.id, baseQuote?.enabled, spendQuote?.enabled]);

    const handleApplyBonus = () => {
        if (!user || !baseBonus || maximumPoints === 0 || !/^\d+$/.test(bonusDraft)) return;
        const points = Number(bonusDraft);

        if (points < minimumPoints) {
            setBonusInputError(`Минимум для списания — ${formatPoints(minimumPoints)} Б.`);
            return;
        }
        if (!Number.isSafeInteger(points) || points > maximumPoints) {
            setBonusInputError(`Для этого заказа можно списать до ${formatPoints(maximumPoints)} Б.`);
            return;
        }

        setBonusInputError(null);
        setSelectedBonus({ userId: user.id, points });
    };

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

    useEffect(() => {
        setLoadedPeriods(null);

        if (!periodsKey || periodsStoreId === null) return;

        let cancelled = false;
        storeService.getDeliveryPeriods(periodsStoreId, deliveryDate)
            .then(periods => {
                if (!cancelled) setLoadedPeriods({ key: periodsKey, periods });
            })
            .catch(error => {
                if (cancelled) return;
                console.error('Ошибка загрузки периодов доставки:', error);
                setLoadedPeriods({ key: periodsKey, periods: [] });
            });

        return () => { cancelled = true; };
    }, [periodsKey, periodsStoreId, deliveryDate]);

    useEffect(() => {
        if (periodsReady && deliveryTime && !deliveryPeriods.some(period => period.time_range === deliveryTime)) {
            setRecipientData(prev => ({ ...prev, delivery_time: '' }));
        }
    }, [periodsReady, deliveryPeriods, deliveryTime]);

    useEffect(() => {
        if (!isOpen || !quoteKey || defaultDeliveryStoreId === null || latitude === null || longitude === null) {
            setResolvedDeliveryStore(null);
            setIsCalculatingDelivery(false);
            setDeliveryCost(0);
            setDeliveryZoneId(null);
            setDeliveryMessage(null);
            return;
        }

        let cancelled = false;
        setIsCalculatingDelivery(true);
        setDeliveryMessage(null);

        const timeoutId = setTimeout(async () => {
            try {
                const response = await orderService.calculateDelivery({
                    store_id: defaultDeliveryStoreId,
                    latitude,
                    longitude,
                    subtotal: subtotal - discount,
                    delivery_date: deliveryDate || undefined,
                    delivery_time: deliveryTime || undefined,
                });
                if (cancelled) return;

                if (response.success && response.data) {
                    setResolvedDeliveryStore({ key: quoteKey, id: response.data.store_id });
                    setDeliveryCost(response.data.delivery_cost);
                    setDeliveryZoneId(response.data.zone_id);
                    setDeliveryMessage(response.data.message);
                } else {
                    setResolvedDeliveryStore(null);
                    setDeliveryCost(0);
                    setDeliveryZoneId(null);
                    setDeliveryMessage(response.message || 'Адрес находится вне зон доставки');
                }
            } catch (error: any) {
                if (cancelled) return;
                setResolvedDeliveryStore(null);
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
                if (!cancelled) setIsCalculatingDelivery(false);
            }
        }, 1000);

        return () => {
            cancelled = true;
            clearTimeout(timeoutId);
        };
    }, [isOpen, quoteKey, defaultDeliveryStoreId, latitude, longitude, deliveryDate, deliveryTime, subtotal, discount]);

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
                city_id: selectedCityId,
                delivery_date: recipientData.delivery_date || undefined,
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
        if (waitingForDeliveryStore) {
            setShowAddressHint(true);
            return false;
        }

        const errors: {[key: string]: boolean} = {};
        const hasAvailableTime = deliveryTime && deliveryPeriods.some(period => period.time_range === deliveryTime);

        // Валидация заказчика (только для гостей)
        if (!user) {
            if (!customerData.name.trim()) {
                errors['customer_name'] = true;
            }
            if (!customerData.phone.trim() || customerData.phone === '+7') {
                errors['customer_phone'] = true;
            }
            if (!customerData.email.trim()) {
                errors['customer_email'] = true;
            }
        }

        if (deliveryMode === 'delivery') {
            // Валидация получателя для доставки
            if (!recipientData.address.trim()) {
                errors['recipient_address'] = true;
            }
            // Проверяем координаты только если адрес не "Уточнить у получателя"
            if (!clarifyWithRecipient && (latitude === null || longitude === null)) {
                errors['recipient_address'] = true;
                alert('Пожалуйста, выберите адрес из выпадающего списка подсказок, чтобы система могла определить координаты для расчета доставки');
            }
            if (!recipientData.delivery_date) {
                errors['recipient_delivery_date'] = true;
            }
            if (!hasAvailableTime) {
                errors['recipient_delivery_time'] = true;
            }
        } else {
            // Валидация для самовывоза
            if (!recipientData.delivery_date) {
                errors['pickup_date'] = true;
            }
            if (!hasAvailableTime) {
                errors['pickup_time'] = true;
            }
        }

        setValidationErrors(errors);
        return Object.keys(errors).length === 0;
    };

    // Показывать кнопку Сплита: включен в настройках + сумма >= минимальной
    const splitMinAmount = storeDetail?.payment_settings?.yandex_pay_min_amount != null
        ? Number(storeDetail.payment_settings.yandex_pay_min_amount)
        : 0;
    const showSplitButton = !!(
        storeDetail?.payment_settings?.yandex_pay_enabled &&
        total >= splitMinAmount
    );

    const buildOrderData = (paymentType: string, yandexPayMethod?: string) => {
        const orderData: any = {
            deliveryType: deliveryMode,
            address: clarifyWithRecipient ? 'Уточнить у получателя' : recipientData.address,
            recipientName: recipientData.name,
            recipientPhone: recipientData.phone,
            deliveryDate: recipientData.delivery_date,
            deliveryTime: recipientData.delivery_time,
            paymentType,
            isAnonymous: isAnonymous,
            comment: comment,
            latitude: clarifyWithRecipient ? null : recipientData.latitude,
            longitude: clarifyWithRecipient ? null : recipientData.longitude,
            promoCode: appliedPromo,
            bonusPoints: confirmedSpend?.spent_points,
            cityId: selectedCityId,
            storeId: orderStoreId,
            expectedDeliveryStoreId: needsDeliveryAddress ? deliveryStoreId : undefined,
        };

        if (yandexPayMethod) {
            orderData.yandexPayMethod = yandexPayMethod;
        }

        // Если пользователь не авторизован — добавляем данные заказчика
        if (!user) {
            orderData.customerName = customerData.name;
            orderData.customerPhone = customerData.phone;
            orderData.customerEmail = customerData.email;
        }

        return orderData;
    };

    const submitOrder = async (paymentType: string, yandexPayMethod?: string) => {
        if (isSubmitting || bonusBlocksSubmit || !onSubmit || !validateForm()) return;

        setIsSubmitting(true);
        try {
            await onSubmit(buildOrderData(paymentType, yandexPayMethod));
        } catch (error) {
            const code = (error as { response?: { data?: { code?: string } } })?.response?.data?.code;
            if (code === 'delivery_period_full' || code === 'delivery_period_unavailable' || code === 'delivery_store_changed') {
                setRecipientData(prev => ({ ...prev, delivery_time: '' }));
                setPeriodsRevision(prev => prev + 1);
                if (code === 'delivery_store_changed') setAddressRevision(prev => prev + 1);
            }
            const bonusErrors = (error as { response?: { data?: { errors?: { bonus_points?: string[] } } } })?.response?.data?.errors?.bonus_points;
            if (bonusErrors?.[0]) {
                setBonusInputError(bonusErrors[0]);
                setSelectedBonus(null);
                setBonusRevision(revision => revision + 1);
            }
            setIsSubmitting(false);
        }
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        void submitOrder('online');
    };

    const handleSplitSubmit = () => submitOrder('yandex_pay', 'SPLIT');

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
        setShowAddressHint(false);
        if (!clarifyWithRecipient) {
            // Активируем toggle - заполняем адрес и блокируем
            setRecipientData({
                ...recipientData,
                address: 'Уточнить у получателя',
                latitude: null,
                longitude: null,
                delivery_time: '',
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
                longitude: null,
                delivery_time: '',
            });
            setClarifyWithRecipient(false);
            // Сбрасываем стоимость доставки
            setDeliveryCost(0);
            setDeliveryZoneId(null);
            setDeliveryMessage(null);
        }
    };

    const changeDeliveryMode = (mode: DeliveryMode) => {
        if (mode === deliveryMode) return;

        setDeliveryMode(mode);
        setShowAddressHint(false);
        setRecipientData(prev => ({ ...prev, delivery_time: '' }));
    };

    const changePickupStore = (storeId: number) => {
        if (storeId === activeStoreId) return;

        setAppStoreId(storeId);
        setRecipientData(prev => ({ ...prev, delivery_time: '' }));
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
                            {!pickupDisabled && (
                                <div className="checkout-delivery-toggle">
                                    <button
                                        type="button"
                                        className={`checkout-delivery-toggle-btn ${deliveryMode === 'delivery' ? 'active' : ''}`}
                                        onClick={() => changeDeliveryMode('delivery')}
                                    >
                                        С доставкой
                                    </button>
                                    <button
                                        type="button"
                                        className={`checkout-delivery-toggle-btn ${deliveryMode === 'pickup' ? 'active' : ''}`}
                                        onClick={() => changeDeliveryMode('pickup')}
                                    >
                                        Самовывоз
                                    </button>
                                </div>
                            )}

                            {deliveryMode === 'delivery' ? (
                                <>
                                {/* Блок 1: Заказчик (только для гостей) */}
                                {!user && (
                                <CollapsibleBlock title="Заказчик" defaultOpen={true}>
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
                                    </div>
                                </CollapsibleBlock>
                                )}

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

                                        <div className="checkout-form-group checkout-address-group">
                                            <label className="checkout-form-label">Адрес <span className="required-asterisk">*</span></label>
                                            <AddressAutocomplete
                                                value={recipientData.address}
                                                onChange={(value, fromSuggestion) => {
                                                    setRecipientData(prev => fromSuggestion
                                                        ? { ...prev, address: value }
                                                        : { ...prev, address: value, latitude: null, longitude: null, delivery_time: '' });
                                                    setShowAddressHint(false);
                                                    if (validationErrors['recipient_address']) {
                                                        setValidationErrors({ ...validationErrors, recipient_address: false });
                                                    }
                                                }}
                                                onCoordinatesChange={(latitude, longitude) => {
                                                    setRecipientData(prev => ({ ...prev, latitude, longitude, delivery_time: '' }));
                                                    if (latitude !== null && longitude !== null) {
                                                        setAddressRevision(prev => prev + 1);
                                                    }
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
                                        <div className="checkout-toggle-field">
                                            <span className="checkout-toggle-label">Анонимный заказ</span>
                                            <button
                                                type="button"
                                                className={`checkout-toggle ${isAnonymous ? 'active' : ''}`}
                                                onClick={() => setIsAnonymous(!isAnonymous)}
                                            >
                                                <span className="checkout-toggle-circle"></span>
                                            </button>
                                        </div>
                                        {isAnonymous && (
                                            <p className="checkout-checkbox-hint" style={{ marginTop: '-8px' }}>Не говорить получателю от кого заказ</p>
                                        )}
                                        <div
                                            className={`checkout-form-row${waitingForDeliveryStore ? ' checkout-schedule-locked' : ''}${showAddressHint ? ' checkout-schedule-hint-open' : ''}`}
                                            tabIndex={waitingForDeliveryStore ? 0 : undefined}
                                            aria-describedby={waitingForDeliveryStore ? 'checkout-schedule-hint' : undefined}
                                            onClick={waitingForDeliveryStore ? () => setShowAddressHint(open => !open) : undefined}
                                            onBlur={() => setShowAddressHint(false)}
                                        >
                                            <div className="checkout-form-group">
                                                <label className="checkout-form-label">Дата доставки <span className="required-asterisk">*</span></label>
                                                <input
                                                    type="date"
                                                    name="delivery_date"
                                                    value={recipientData.delivery_date}
                                                    onChange={handleRecipientChange}
                                                    min={todayDate}
                                                    disabled={waitingForDeliveryStore}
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
                                                    disabled={waitingForDeliveryStore || !periodsReady}
                                                    className={`checkout-form-input checkout-delivery-time-input ${validationErrors['recipient_delivery_time'] ? 'error' : ''}`}
                                                >
                                                    <option value="">
                                                        {waitingForDeliveryStore || !recipientData.delivery_date
                                                            ? 'Выберите дату'
                                                            : !periodsReady
                                                                ? 'Загрузка…'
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
                                            {waitingForDeliveryStore && (
                                                <span className="checkout-schedule-hint" id="checkout-schedule-hint" role="tooltip">
                                                    Сначала выберите адрес доставки
                                                </span>
                                            )}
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
                                                    onStoreSelect={stores.length > 1 ? changePickupStore : undefined}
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
                                                        onClick={() => changePickupStore(store.id)}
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
                                                    disabled={!periodsReady}
                                                    className={`checkout-form-input checkout-delivery-time-input ${validationErrors['pickup_time'] ? 'error' : ''}`}
                                                >
                                                    <option value="">
                                                        {!recipientData.delivery_date
                                                            ? 'Выберите дату'
                                                            : !periodsReady
                                                                ? 'Загрузка…'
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

                                {/* Блок 3: Заказчик (только для гостей) */}
                                {!user && (
                                <CollapsibleBlock title="Заказчик" defaultOpen={true}>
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
                                )}


                                </>
                            )}
                            <CollapsibleBlock title="Комментарий к заказу" defaultOpen={true}>
                                <textarea
                                    value={comment}
                                    onChange={(e) => setComment(e.target.value)}
                                    className="checkout-form-textarea checkout-comment-full"
                                    placeholder="Добавить комментарий к заказу..."
                                    rows={3}
                                />
                            </CollapsibleBlock>
                        </div>

                        {/* Правая колонка */}
                        <div className="checkout-modal-column-right">
                                {/* Промокод и списание баллов */}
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
                                    {showSpend && (
                                        <section className="checkout-bonus-spend" aria-labelledby={`${bonusInputId}-title`} aria-busy={isUpdatingBase || isQuotingSpend}>
                                            <div className="checkout-bonus-heading">
                                                <h3 id={`${bonusInputId}-title`}>Списать баллы</h3>
                                                {visibleBaseBonus?.balance !== undefined && (
                                                    <p className="checkout-bonus-balance">Баланс: {formatPoints(visibleBaseBonus.balance)} Б</p>
                                                )}
                                            </div>
                                            <div className="checkout-bonus-controls">
                                                <div className="checkout-bonus-field">
                                                    <input
                                                        id={bonusInputId}
                                                        type="text"
                                                        inputMode="numeric"
                                                        autoComplete="off"
                                                        value={bonusDraft}
                                                        maxLength={10}
                                                        placeholder="Количество"
                                                        aria-labelledby={`${bonusInputId}-title`}
                                                        aria-describedby={`${bonusInputId}-limit ${bonusInputId}-message`}
                                                        disabled={!baseBonus || maximumPoints === 0 || isSubmitting}
                                                        onChange={event => {
                                                            setBonusDraft(event.target.value.replace(/\D/g, ''));
                                                            setBonusInputError(null);
                                                            setSelectedBonus(null);
                                                        }}
                                                        onKeyDown={event => {
                                                            if (event.key === 'Enter') {
                                                                event.preventDefault();
                                                                if (!bonusPoints && !isSubmitting) handleApplyBonus();
                                                            }
                                                        }}
                                                    />
                                                    <span id={`${bonusInputId}-limit`} className="checkout-bonus-limit">
                                                        Максимум {formatPoints(visibleMaximumPoints)} Б
                                                    </span>
                                                </div>
                                                <button
                                                    type="button"
                                                    className="checkout-bonus-button"
                                                    disabled={isSubmitting || (!bonusPoints && (!baseBonus || maximumPoints === 0 || !bonusDraft))}
                                                    onClick={bonusPoints > 0 ? clearBonusSpend : handleApplyBonus}
                                                >
                                                    {bonusPoints > 0 ? 'Отменить' : 'Списать'}
                                                </button>
                                            </div>
                                            <div id={`${bonusInputId}-message`} className="checkout-bonus-message" aria-live="polite">
                                                {bonusInputError || invalidSelection || baseQuoteError ? (
                                                    <p className="checkout-promo-error">{bonusInputError || invalidSelection || baseQuoteError}</p>
                                                ) : visibleSpend ? (
                                                    <p className="checkout-promo-success">Будет списано {formatPoints(visibleSpend.spent_points)} Б.</p>
                                                ) : bonusPoints > 0 && (isUpdatingBase || isQuotingSpend) ? (
                                                    <p className="checkout-bonus-balance">Уточняем условия списания…</p>
                                                ) : !isUpdatingBase && maximumPoints === 0 && unavailableReason ? (
                                                    <p className="checkout-bonus-balance">{unavailableReason}</p>
                                                ) : null}
                                            </div>
                                        </section>
                                    )}
                                </div>

                                {/* Блок: Согласие на обработку данных */}
                                <div className="white-block">
                                    <div className="auth-form-consent-label">
                                        <input
                                            type="checkbox"
                                            checked={consentChecked}
                                            id={`${consentId}-checkbox`}
                                            aria-labelledby={consentId}
                                            onChange={(e) => setConsentChecked(e.target.checked)}
                                            className="checkout-checkbox"
                                        />
                                        <span id={consentId} className="auth-form-consent-text checkout-consent-text">
                                            <label htmlFor={`${consentId}-checkbox`}>Я соглашаюсь на</label>{' '}
                                            <a href="#data-processing" className="cookie-consent-link" onClick={event => { event.preventDefault(); setIsDataProcessingConsentOpen(true); }}>обработку персональных данных</a>
                                            {' и с '}
                                            <a href="#privacy-policy" className="cookie-consent-link" onClick={event => { event.preventDefault(); setIsPrivacyPolicyOpen(true); }}>политикой конфиденциальности</a>
                                            {' и '}
                                            <a href="#cookie-policy" className="cookie-consent-link" onClick={event => { event.preventDefault(); setIsCookiePolicyOpen(true); }}>политикой использования файлов cookie</a>.
                                        </span>
                                    </div>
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
                                        {visibleSpend && (
                                            <div className="checkout-total-row">
                                                <span>Списание баллов:</span>
                                                <span>−{formatPoints(visibleSpend.spent_points)} ₽</span>
                                            </div>
                                        )}
                                        <div className="checkout-total-row checkout-total-final">
                                            <span>Итого:</span>
                                            <span>{total.toLocaleString('ru-RU')} ₽</span>
                                        </div>
                                    </div>

                                    <button type="submit" className="btn-primary" disabled={isSubmitting || bonusBlocksSubmit || !consentChecked}>
                                        {isSubmitting ? (
                                            <span className="checkout-submit-loading">
                                                <svg className="checkout-spinner" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <circle cx="10" cy="10" r="8" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeDasharray="50.26" strokeDashoffset="25.13" />
                                                </svg>
                                                Оформляем...
                                            </span>
                                        ) : (
                                            <span className="checkout-submit-label">
                                                Оформить заказ
                                                {earnedPoints > 0 && (
                                                    <span className="product-bonus-badge product-bonus-badge--modal">+{formatPoints(earnedPoints)} Б</span>
                                                )}
                                            </span>
                                        )}
                                    </button>

                                    {showSplitButton && (
                                        <button
                                            type="button"
                                            className="btn-primary"
                                            disabled={isSubmitting || bonusBlocksSubmit || !consentChecked}
                                            onClick={handleSplitSubmit}
                                            style={{
                                                backgroundColor: '#242424',
                                                display: 'flex',
                                                flexDirection: 'column',
                                                alignItems: 'center',
                                                justifyContent: 'center',
                                                gap: '2px',
                                                color: '#fff',
                                                transition: 'filter 0.15s ease',
                                            }}
                                            onMouseDown={(e) => (e.currentTarget.style.filter = 'brightness(0.85)')}
                                            onMouseUp={(e) => (e.currentTarget.style.filter = 'none')}
                                            onMouseLeave={(e) => (e.currentTarget.style.filter = 'none')}
                                        >
                                            {isSubmitting ? (
                                                <span className="checkout-submit-loading">
                                                    <svg className="checkout-spinner" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <circle cx="10" cy="10" r="8" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeDasharray="50.26" strokeDashoffset="25.13" />
                                                    </svg>
                                                    Оформляем...
                                                </span>
                                            ) : (
                                                <>
                                                    <span style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                                                    Оплатить частями в
                                                    <svg width="17" height="17" viewBox="0 0 17 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <g clipPath="url(#clip0_split)">
                                                            <g clipPath="url(#clip1_split)">
                                                                <mask id="mask0_split" style={{ maskType: 'alpha' }} maskUnits="userSpaceOnUse" x="-1" y="0" width="15" height="17">
                                                                    <path fillRule="evenodd" clipRule="evenodd" d="M13.2598 12.808C13.2716 12.813 13.2775 12.8156 13.2773 12.8156C13.272 12.8204 13.2666 12.8253 13.2611 12.8302C13.2782 12.8379 13.2869 12.842 13.2866 12.8423C13.2838 12.8449 13.2809 12.8476 13.2779 12.8503C13.291 12.8563 13.2976 12.8595 13.2973 12.8597C13.292 12.8644 13.2866 12.8693 13.2809 12.8743C13.2862 12.8767 13.2904 12.8787 13.2936 12.8802C13.2988 12.8825 13.3013 12.8837 13.3011 12.8837C13.2969 12.8876 13.2924 12.8917 13.2878 12.8959C13.3073 12.9052 13.3173 12.9101 13.3171 12.9104C13.3131 12.9141 13.3089 12.9179 13.3045 12.9218C13.321 12.9299 13.3294 12.9342 13.3291 12.9344L13.3265 12.9368L13.3251 12.9381L13.3216 12.9413C13.3322 12.9465 13.3376 12.9491 13.3374 12.9491C13.3318 12.9541 13.3256 12.9596 13.319 12.9654C13.3373 12.9747 13.3468 12.9796 13.3465 12.9798L13.3442 12.9819L13.3424 12.9837C13.3407 12.9852 13.3391 12.9867 13.3374 12.9883C13.3551 12.9975 13.3642 13.0023 13.364 13.0025C13.3602 13.0059 13.3562 13.0096 13.3518 13.0135L13.358 13.0167C13.36 13.0178 13.3616 13.0186 13.3629 13.0193C13.3653 13.0206 13.3665 13.0212 13.3664 13.0212L13.3514 13.0349C13.3685 13.0441 13.3773 13.049 13.3771 13.0492L13.3662 13.0587C13.3815 13.0672 13.3894 13.0717 13.3891 13.0719L13.3874 13.0735L13.3807 13.0798C13.3843 13.0818 13.3873 13.0835 13.3898 13.0848C13.3924 13.0863 13.3943 13.0874 13.3956 13.0881C13.3969 13.0889 13.3976 13.0893 13.3975 13.0893L13.3814 13.1037C13.398 13.1134 13.4066 13.1185 13.4064 13.1187L13.3958 13.1281C13.4102 13.1367 13.4176 13.1412 13.4174 13.1414L13.4064 13.1511C13.4121 13.1546 13.4167 13.1574 13.42 13.1595C13.4246 13.1624 13.4269 13.1639 13.4268 13.164L13.4163 13.1733C13.4304 13.182 13.4377 13.1866 13.4376 13.1867L13.4225 13.2003C13.4386 13.2105 13.4469 13.2159 13.4467 13.2161L13.4401 13.2219C13.4516 13.2293 13.4574 13.2333 13.4573 13.2335L13.4451 13.2442C13.4568 13.2519 13.4629 13.256 13.4628 13.2561L13.4546 13.2633C13.4697 13.2735 13.4775 13.2788 13.4774 13.2788L13.4704 13.285C13.4821 13.2931 13.488 13.2973 13.4879 13.2976C13.4848 13.3005 13.4801 13.3047 13.4742 13.3099C13.4887 13.3201 13.4962 13.3254 13.4961 13.3256L13.4827 13.3373C13.4951 13.3462 13.5015 13.3508 13.5014 13.3509L13.4924 13.3588C13.5089 13.3709 13.5175 13.3774 13.5174 13.3776L13.512 13.3823C13.5167 13.3858 13.5202 13.3885 13.5227 13.3904C13.5255 13.3925 13.527 13.3936 13.5269 13.3937L13.5157 13.4039C13.5229 13.4093 13.5279 13.4132 13.5307 13.4155C13.5325 13.4169 13.5334 13.4176 13.5333 13.4176L13.5264 13.4238C13.5399 13.4344 13.5468 13.4401 13.5467 13.4404L13.5377 13.4484C13.5419 13.4518 13.5454 13.4546 13.5482 13.4568C13.5514 13.4594 13.5537 13.4612 13.5549 13.4622C13.5556 13.4628 13.5559 13.4631 13.5559 13.4631C13.5556 13.4632 13.5538 13.4648 13.5507 13.4674C13.5612 13.476 13.5667 13.4804 13.5666 13.4804L13.5544 13.4912C13.5689 13.5034 13.5765 13.5097 13.5764 13.5098L13.5699 13.5156C13.583 13.5267 13.5897 13.5324 13.5897 13.5325L13.5821 13.5392C13.5942 13.5497 13.6004 13.5552 13.6004 13.5552L13.5907 13.5638L13.6067 13.5779L13.5983 13.5853C13.6102 13.5962 13.6164 13.6019 13.6164 13.6019L13.6093 13.6082C13.6168 13.6152 13.622 13.62 13.6247 13.6225C13.6262 13.6239 13.627 13.6246 13.627 13.6246L13.6229 13.6282L13.6431 13.6473L13.6328 13.6564L13.6469 13.67L13.6391 13.6769L13.6565 13.694L13.6486 13.7009L13.6656 13.7181L13.4827 13.8836C11.9249 15.3352 9.85425 16.1085 7.72628 16.0334C5.59832 15.9583 3.58734 15.0409 2.13575 13.4831C0.684156 11.9253 -0.0891464 9.85465 -0.0140417 7.72668C0.0555143 5.75593 0.84747 3.88552 2.20152 2.46686C2.34881 2.309 2.50486 2.15673 2.6697 2.01067L2.67474 2.00643L2.68077 2.00136C2.81518 1.88723 2.95317 1.77793 3.09442 1.67352L3.10516 1.66551C3.19958 1.59447 3.29536 1.5257 3.39242 1.45921C4.83993 0.45955 6.58097 -0.0474973 8.35447 0.0290383C9.01929 0.057729 9.67251 0.167729 10.3008 0.35308C11.0513 0.569687 11.7772 0.897421 12.4523 1.33921C12.9408 1.65592 13.4021 2.03311 13.826 2.47254C13.8268 2.47362 13.8277 2.47489 13.8286 2.47638L13.83 2.4779C13.8314 2.47957 13.8323 2.48214 13.8328 2.48565C13.836 2.49088 13.8395 2.49768 13.8425 2.50641C13.9229 2.65806 13.961 3.48042 8.05617 8.057L12.4023 12.4431C12.9328 12.6604 13.2693 12.7992 13.2676 12.8009C13.265 12.8033 13.2624 12.8056 13.2598 12.808Z" fill="white"/>
                                                                </mask>
                                                                <g mask="url(#mask0_split)">
                                                                    <circle cx="8.00961" cy="8.00961" r="8.00961" fill="url(#paint0_split)"/>
                                                                </g>
                                                                <path d="M10.3671 6.21143C9.25774 7.12853 7.80266 8.27657 5.89771 9.69561C7.36747 11.2201 8.94403 12.4536 10.3657 13.1945C11.7874 13.9354 12.9221 14.0875 13.4588 13.603C13.9954 13.1184 13.934 12.001 13.2906 10.5486C12.6952 9.19634 11.666 7.67585 10.3671 6.21143Z" fill="url(#paint1_split)"/>
                                                                <path d="M10.4926 6.10742L9.89187 6.60001C11.0057 7.82 11.9198 9.19044 12.6276 10.6813C13.2486 12.1057 13.2334 12.8204 13.0331 12.9997C12.8329 13.179 11.9686 13.2245 10.5872 12.4946C9.05703 11.63 7.69464 10.533 6.5078 9.23918L5.81897 9.7518L5.96663 9.89587C8.84342 12.8583 11.9559 14.5453 13.3246 13.9316C13.3652 13.9114 13.4209 13.8912 13.4589 13.8685C13.5119 13.8358 13.5619 13.7986 13.6085 13.7574C13.6578 13.7129 13.7028 13.6639 13.7428 13.6109C14.6375 12.4416 13.279 9.29227 10.572 6.2061L10.4926 6.10742Z" fill="#84EEB1"/>
                                                            </g>
                                                        </g>
                                                        <defs>
                                                            <radialGradient id="paint0_split" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(11.0332 -6.12735) rotate(102.854) scale(43.5627 26.3959)">
                                                                <stop offset="0.0429089" stopColor="#0D9B43"/>
                                                                <stop offset="0.171768" stopColor="#48F56D"/>
                                                                <stop offset="0.218373" stopColor="#43EA68"/>
                                                                <stop offset="0.309234" stopColor="#37CB5A"/>
                                                                <stop offset="0.429804" stopColor="#239A44"/>
                                                                <stop offset="0.482217" stopColor="#1F9140"/>
                                                                <stop offset="0.50288" stopColor="#0BA446"/>
                                                                <stop offset="0.73" stopColor="#085625"/>
                                                                <stop offset="0.8" stopColor="#00421C"/>
                                                            </radialGradient>
                                                            <linearGradient id="paint1_split" x1="11.0038" y1="19.2431" x2="8.04428" y2="-1.95838" gradientUnits="userSpaceOnUse">
                                                                <stop offset="0.1" stopColor="#FF8475"/>
                                                                <stop offset="0.37" stopColor="#E84E43"/>
                                                                <stop offset="0.6" stopColor="#D6261F"/>
                                                                <stop offset="0.79" stopColor="#CC0E08"/>
                                                                <stop offset="0.9" stopColor="#C80500"/>
                                                            </linearGradient>
                                                            <clipPath id="clip0_split">
                                                                <rect width="16.0192" height="16.0192" fill="white"/>
                                                            </clipPath>
                                                            <clipPath id="clip1_split">
                                                                <rect width="16.0192" height="16.0192" rx="1.29398" fill="white"/>
                                                            </clipPath>
                                                        </defs>
                                                    </svg>
                                                    СПЛИТ
                                                    </span>
                                                    <span style={{ fontSize: '11px', opacity: 0.7 }}>
                                                        {Math.ceil(total / 4)} ₽ × 4 платежа
                                                    </span>
                                                </>
                                            )}
                                        </button>
                                    )}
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
