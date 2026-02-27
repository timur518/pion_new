/**
 * DeliveryPickupModal - Модальное окно выбора способа получения заказа
 * Доставка (компактное, 400px) / Самовывоз (расширенное, 755×650px)
 */

import React, { useState, useEffect, useMemo, useRef } from 'react';
import { useCities } from '@/contexts';
import { useStores, useCity } from '@/hooks';
import { orderService } from '@/api/services';
import AddressAutocomplete from '../common/AddressAutocomplete';
import { Store } from '@/api/types';

type DeliveryMode = 'delivery' | 'pickup';

interface DeliveryPickupModalProps {
    isOpen: boolean;
    onClose: () => void;
}

const DeliveryPickupModal: React.FC<DeliveryPickupModalProps> = ({ isOpen, onClose }) => {
    const [mode, setMode] = useState<DeliveryMode>('delivery');
    const [deliveryAddress, setDeliveryAddress] = useState('');
    const [deliveryCoords, setDeliveryCoords] = useState<{ latitude: number | null; longitude: number | null }>({ latitude: null, longitude: null });
    const [deliveryStatus, setDeliveryStatus] = useState<'idle' | 'checking' | 'ok' | 'error'>('idle');
    const [deliveryStatusMessage, setDeliveryStatusMessage] = useState<string | null>(null);
    const [matchedStore, setMatchedStore] = useState<Store | null>(null);
    const [selectedStoreId, setSelectedStoreId] = useState<number | null>(null);
    const [isClosing, setIsClosing] = useState(false);
    const [contentVisible, setContentVisible] = useState(true);

    // Флаг: координаты только что были установлены из подсказки
    // Нужен чтобы onChange не сбрасывал их (оба колбэка вызываются синхронно)
    const coordsJustSetRef = useRef(false);

    const { cities } = useCities();
    const { stores } = useStores();
    const { setSelectedCityId } = useCity();

    useEffect(() => {
        if (isOpen) {
            setMode('delivery');
            setDeliveryAddress('');
            setDeliveryCoords({ latitude: null, longitude: null });
            setDeliveryStatus('idle');
            setDeliveryStatusMessage(null);
            setMatchedStore(null);
            setSelectedStoreId(null);
            setContentVisible(true);
        }
    }, [isOpen]);

    // Проверка зоны доставки по координатам — перебираем все магазины
    useEffect(() => {
        if (mode !== 'delivery' || !deliveryCoords.latitude || !deliveryCoords.longitude || stores.length === 0) {
            return;
        }

        setDeliveryStatus('checking');
        setDeliveryStatusMessage(null);
        setMatchedStore(null);

        const timeoutId = setTimeout(async () => {
            try {
                // Проверяем каждый магазин параллельно
                const results = await Promise.all(
                    stores.map(store =>
                        orderService.calculateDelivery({
                            store_id: store.id,
                            latitude: deliveryCoords.latitude!,
                            longitude: deliveryCoords.longitude!,
                            subtotal: 0,
                        })
                            .then(res => ({ store, res }))
                            .catch(() => null)
                    )
                );

                const matched = results.find(r => r && r.res.success);
                if (matched) {
                    setDeliveryStatus('ok');
                    setMatchedStore(matched.store);
                    setDeliveryStatusMessage(
                        `Доставим из ${matched.store.city.name}, ${matched.store.address}`
                    );
                } else {
                    setDeliveryStatus('error');
                    setDeliveryStatusMessage('Сюда пока не доставляем');
                }
            } catch {
                setDeliveryStatus('error');
                setDeliveryStatusMessage('Не удалось проверить зону доставки');
            }
        }, 600);

        return () => clearTimeout(timeoutId);
    }, [deliveryCoords.latitude, deliveryCoords.longitude, mode, stores]);

    // Плавное переключение режима: fade out → смена → fade in
    const handleModeChange = (newMode: DeliveryMode) => {
        if (newMode === mode) return;
        setContentVisible(false);
        setTimeout(() => {
            setMode(newMode);
            requestAnimationFrame(() => {
                requestAnimationFrame(() => setContentVisible(true));
            });
        }, 180);
    };

    const storesByCity = useMemo(() => {
        return cities.reduce<{ cityId: number; cityName: string; stores: typeof stores }[]>((acc, city) => {
            const cityStores = stores.filter(s => s.city.id === city.id);
            if (cityStores.length > 0) {
                acc.push({ cityId: city.id, cityName: city.name, stores: cityStores });
            }
            return acc;
        }, []);
    }, [cities, stores]);

    const handleClose = () => {
        setIsClosing(true);
        setTimeout(() => {
            setIsClosing(false);
            onClose();
        }, 300);
    };

    // Сохраняем адрес в localStorage и устанавливаем город
    const handleSelectAddress = () => {
        if (!matchedStore || !deliveryAddress) return;
        localStorage.setItem('pionflo_delivery_address', JSON.stringify({
            address: deliveryAddress,
            latitude: deliveryCoords.latitude,
            longitude: deliveryCoords.longitude,
        }));
        setSelectedCityId(matchedStore.city.id);
        handleClose();
    };

    const handleSelectStore = () => {
        if (selectedStoreId === null) return;
        const store = stores.find(s => s.id === selectedStoreId);
        if (store) {
            setSelectedCityId(store.city.id);
            handleClose();
        }
    };

    if (!isOpen && !isClosing) return null;

    const isPickup = mode === 'pickup';

    const selectorButtons = (
        <div className="checkout-delivery-toggle">
            <button
                className={`checkout-delivery-toggle-btn ${!isPickup ? 'active' : ''}`}
                onClick={() => handleModeChange('delivery')}
            >
                Доставка
            </button>
            <button
                className={`checkout-delivery-toggle-btn ${isPickup ? 'active' : ''}`}
                onClick={() => handleModeChange('pickup')}
            >
                Самовывоз
            </button>
        </div>
    );

    return (
        <div
            className={`dp-modal-overlay ${isClosing ? 'closing' : ''}`}
            onClick={handleClose}
        >
            <div
                className={`dp-modal-container ${isPickup ? 'expanded' : ''} ${isClosing ? 'closing' : ''}`}
                onClick={e => e.stopPropagation()}
            >
                {/* Кнопка закрыть */}
                <button onClick={handleClose} className="dp-modal-close btn-circle-35 bg-white">
                    <svg width="8" height="8" viewBox="0 0 8 8" fill="none">
                        <path d="M1 1L7 7M1 7L7 1" stroke="#737373" strokeWidth="1.5" strokeLinecap="round"/>
                    </svg>
                </button>

                {isPickup ? (
                    /* Расширенный вид — Самовывоз */
                    <div className="dp-modal-columns" style={{ opacity: contentVisible ? 1 : 0 }}>
                        <div className="dp-modal-column-left">
                            <h2 className="dp-modal-title">Выберите способ получения</h2>
                            {selectorButtons}
                            <div className="dp-stores-block">
                                {storesByCity.length === 0 ? (
                                    <p className="dp-stores-empty">Магазины не найдены</p>
                                ) : storesByCity.map(({ cityId, cityName, stores: cityStores }) => (
                                    <div key={cityId} className="dp-stores-city-group">
                                        <div className="profile-modal-section-title">{cityName}</div>
                                        {cityStores.map(store => (
                                            <button
                                                key={store.id}
                                                className={`dp-store-item ${selectedStoreId === store.id ? 'active' : ''}`}
                                                onClick={() => setSelectedStoreId(store.id)}
                                            >
                                                <div className="dp-store-item-info">
                                                    <div className="dp-store-address">{store.address}</div>
                                                    {store.working_hours && (
                                                        <div className="dp-store-hours">{store.working_hours}</div>
                                                    )}
                                                </div>
                                                {selectedStoreId === store.id && (
                                                    <div className="dp-store-check">
                                                        <svg width="10" height="8" viewBox="0 0 10 8" fill="none">
                                                            <path d="M1 4L3.5 6.5L9 1" stroke="white" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"/>
                                                        </svg>
                                                    </div>
                                                )}
                                            </button>
                                        ))}
                                    </div>
                                ))}
                            </div>
                            <button
                                className={`btn-primary${selectedStoreId === null ? ' dp-select-btn' : ''}`}
                                onClick={handleSelectStore}
                                disabled={selectedStoreId === null}
                            >
                                Выбрать магазин
                            </button>
                        </div>

                        {/* Правая колонка — заглушка карты */}
                        <div className="dp-modal-column-right">
                            <div className="dp-map-placeholder">
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#CCCCCC" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0118 0z"/>
                                    <circle cx="12" cy="10" r="3"/>
                                </svg>
                                <span>Карта</span>
                            </div>
                        </div>
                    </div>
                ) : (
                    /* Компактный вид — Доставка */
                    <div className="dp-modal-content" style={{ opacity: contentVisible ? 1 : 0 }}>
                        <h2 className="dp-modal-title">Выберите способ получения</h2>
                        {selectorButtons}
                        <div className="dp-delivery-block">
                            <p className="profile-modal-section-title">Введите адрес доставки</p>
                            <AddressAutocomplete
                                value={deliveryAddress}
                                onChange={(value) => {
                                    setDeliveryAddress(value);
                                    // Если координаты только что пришли из подсказки — не сбрасываем их
                                    if (coordsJustSetRef.current) {
                                        coordsJustSetRef.current = false;
                                        return;
                                    }
                                    // Пользователь печатает вручную — сбрасываем всё
                                    setDeliveryCoords({ latitude: null, longitude: null });
                                    setDeliveryStatus('idle');
                                    setDeliveryStatusMessage(null);
                                    setMatchedStore(null);
                                }}
                                onCoordinatesChange={(latitude, longitude) => {
                                    if (latitude && longitude) {
                                        coordsJustSetRef.current = true; // сигнализируем onChange
                                    }
                                    setDeliveryCoords({ latitude, longitude });
                                    if (!latitude || !longitude) {
                                        setDeliveryStatus('idle');
                                        setDeliveryStatusMessage(null);
                                        setMatchedStore(null);
                                    }
                                }}
                                className="profile-section-input"
                                placeholder="Город, улица, дом, квартира"
                            />
                            {deliveryStatus === 'checking' && (
                                <p className="dp-delivery-status checking">Проверяем зону доставки…</p>
                            )}
                            {deliveryStatus === 'ok' && deliveryStatusMessage && (
                                <p className="dp-delivery-status ok">✓ {deliveryStatusMessage}</p>
                            )}
                            {deliveryStatus === 'error' && deliveryStatusMessage && (
                                <p className="dp-delivery-status error">{deliveryStatusMessage}</p>
                            )}
                            <button
                                className={`btn-primary${deliveryStatus !== 'ok' ? ' dp-select-btn' : ''}`}
                                onClick={handleSelectAddress}
                                disabled={deliveryStatus !== 'ok'}
                            >
                                Выбрать адрес
                            </button>
                        </div>
                        <p className="dp-disclaimer">В зависимости от выбора<br/>будет предложен ассортимент из наличия</p>
                    </div>
                )}
            </div>
        </div>
    );
};

export default DeliveryPickupModal;

