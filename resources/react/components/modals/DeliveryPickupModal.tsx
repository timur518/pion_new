/**
 * DeliveryPickupModal - Модальное окно выбора города/магазина
 *
 * Экран 1 (cities): список городов.
 *   - Один магазин в городе → сразу выбираем.
 *   - Несколько → переход на экран 2.
 * Экран 2 (stores): список магазинов города + карта Яндекс.
 */

import React, { useState, useEffect, useMemo, useRef, useCallback } from 'react';
import { useCities } from '@/contexts';
import { useStores, useCity } from '@/hooks';
import { Store } from '@/api/types';

const YMAPS_API_KEY = import.meta.env.VITE_YANDEX_MAPS_API_KEY as string;

type Screen = 'cities' | 'stores';

interface CityData {
    cityId: number;
    cityName: string;
    cityLat: number | null;
    cityLng: number | null;
    stores: Store[];
}

/* ─── Склонение существительных ─── */
const pluralize = (n: number, one: string, few: string, many: string): string => {
    const mod10 = n % 10;
    const mod100 = n % 100;
    if (mod100 >= 11 && mod100 <= 14) return many;
    if (mod10 === 1) return one;
    if (mod10 >= 2 && mod10 <= 4) return few;
    return many;
};

/* ─── Яндекс Карта ─── */
interface StoreMapProps {
    stores: Store[];
    cityLat: number | null;
    cityLng: number | null;
    selectedStoreId: number | null;
    onStoreSelect: (storeId: number) => void;
}

const StoreMap: React.FC<StoreMapProps> = ({ stores, cityLat, cityLng, selectedStoreId, onStoreSelect }) => {
    const containerRef = useRef<HTMLDivElement>(null);
    const mapRef = useRef<any>(null);
    const placemarkRefs = useRef<Map<number, any>>(new Map());
    const onStoreSelectRef = useRef(onStoreSelect);
    onStoreSelectRef.current = onStoreSelect;

    // Загружаем скрипт Яндекс Карт один раз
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

    // Инициализация карты
    useEffect(() => {
        if (!containerRef.current) return;
        let destroyed = false;

        const centerLat = cityLat ?? 55.7522;
        const centerLng = cityLng ?? 37.6156;

        loadYmaps().then((ymaps: any) => {
            if (destroyed || !containerRef.current) return;

            const map = new ymaps.Map(containerRef.current, {
                center: [centerLat, centerLng],
                zoom: 10,
                controls: ['zoomControl'],
            });
            mapRef.current = map;

            // Добавляем маркеры магазинов
            stores.forEach(store => {
                const lat = parseFloat(store.latitude ?? '');
                const lng = parseFloat(store.longitude ?? '');
                if (isNaN(lat) || isNaN(lng)) return;

                const isSelected = store.id === selectedStoreId;
                const placemark = new ymaps.Placemark(
                    [lat, lng],
                    { balloonContent: store.address },
                    {
                        preset: isSelected
                            ? 'islands#redDotIconWithCaption'
                            : 'islands#pinkDotIcon',
                        iconColor: isSelected ? '#CF0025' : '#FFAFBC',
                    }
                );
                placemark.events.add('click', () => onStoreSelectRef.current(store.id));
                map.geoObjects.add(placemark);
                placemarkRefs.current.set(store.id, placemark);
            });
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
    }, [cityLat, cityLng]);

    // Обновляем иконки маркеров при смене выбранного магазина
    useEffect(() => {
        placemarkRefs.current.forEach((placemark, storeId) => {
            const isSelected = storeId === selectedStoreId;
            placemark.options.set({
                preset: isSelected ? 'islands#redDotIconWithCaption' : 'islands#pinkDotIcon',
                iconColor: isSelected ? '#CF0025' : '#FFAFBC',
            });
        });

        // Центрируем карту на выбранном магазине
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

interface DeliveryPickupModalProps {
    isOpen: boolean;
    onClose: () => void;
}

const DeliveryPickupModal: React.FC<DeliveryPickupModalProps> = ({ isOpen, onClose }) => {
    const [screen, setScreen] = useState<Screen>('cities');
    const [selectedCityData, setSelectedCityData] = useState<CityData | null>(null);
    const [selectedStoreId, setSelectedStoreId] = useState<number | null>(null);
    const [isClosing, setIsClosing] = useState(false);
    const [contentVisible, setContentVisible] = useState(true);
    // Карта монтируется только после завершения анимации расширения модала
    const [mapReady, setMapReady] = useState(false);

    const { cities } = useCities();
    const { stores } = useStores();
    const { setSelectedCityId, setSelectedStoreId: setAppStoreId } = useCity();

    useEffect(() => {
        if (isOpen) {
            setScreen('cities');
            setSelectedCityData(null);
            setSelectedStoreId(null);
            setContentVisible(true);
            setMapReady(false);
        }
    }, [isOpen]);

    const storesByCity = useMemo<CityData[]>(() => {
        return cities.reduce<CityData[]>((acc, city) => {
            const cityStores = stores.filter(s => s.city.id === city.id);
            if (cityStores.length > 0) {
                acc.push({
                    cityId: city.id,
                    cityName: city.name,
                    cityLat: city.latitude ? parseFloat(city.latitude) : null,
                    cityLng: city.longitude ? parseFloat(city.longitude) : null,
                    stores: cityStores,
                });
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

    /** Плавный переход между экранами: fade out → переключение → fade in */
    const navigateTo = (newScreen: Screen, onSwitch?: () => void) => {
        setContentVisible(false);
        setTimeout(() => {
            onSwitch?.();
            setScreen(newScreen);
            requestAnimationFrame(() => requestAnimationFrame(() => setContentVisible(true)));
        }, 180);
    };

    const handleCityClick = (cityData: CityData) => {
        if (cityData.stores.length === 1) {
            // Один магазин — сразу выбираем город, магазин и закрываем
            setSelectedCityId(cityData.cityId);
            setAppStoreId(cityData.stores[0].id);
            handleClose();
        } else {
            // Несколько магазинов — показываем список выбора
            navigateTo('stores', () => {
                setSelectedCityData(cityData);
                setSelectedStoreId(null);
                // Ждём завершения анимации расширения модала (400ms) + буфер
                // прежде чем монтировать карту, иначе она обрезается
                setTimeout(() => setMapReady(true), 420);
            });
        }
    };

    const handleBack = () => {
        setMapReady(false);
        navigateTo('cities', () => {
            setSelectedCityData(null);
            setSelectedStoreId(null);
        });
    };

    const handleSelectStore = () => {
        if (selectedStoreId === null || !selectedCityData) return;
        setSelectedCityId(selectedCityData.cityId);
        setAppStoreId(selectedStoreId);
        handleClose();
    };

    if (!isOpen && !isClosing) return null;

    const isExpanded = screen === 'stores';

    return (
        <div
            className={`dp-modal-overlay ${isClosing ? 'closing' : ''}`}
            onClick={handleClose}
        >
            <div
                className={`dp-modal-container ${isExpanded ? 'expanded' : ''} ${isClosing ? 'closing' : ''}`}
                onClick={e => e.stopPropagation()}
            >
                {/* Кнопка закрыть */}
                <button onClick={handleClose} className="dp-modal-close btn-circle-35 bg-white">
                    <svg width="8" height="8" viewBox="0 0 8 8" fill="none">
                        <path d="M1 1L7 7M1 7L7 1" stroke="#737373" strokeWidth="1.5" strokeLinecap="round"/>
                    </svg>
                </button>

                {isExpanded ? (
                    /* ── Экран 2: магазины города ── */
                    <div className="dp-stores-screen" style={{ opacity: contentVisible ? 1 : 0 }}>
                        {/* Шапка — во всю ширину */}
                        <div className="dp-modal-header-row">
                            <button className="dp-back-btn" onClick={handleBack} aria-label="Назад">
                                <svg width="8" height="13" viewBox="0 0 8 13" fill="none">
                                    <path d="M7 1L1 6.5L7 12" stroke="#222222" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/>
                                </svg>
                            </button>
                            <h2 className="dp-modal-title dp-modal-title--stores">
                                {selectedCityData?.cityName}
                            </h2>
                        </div>

                        {/* Две колонки: список магазинов + карта */}
                        <div className="dp-modal-columns">
                            <div className="dp-modal-column-left">
                                <div className="dp-stores-block">
                                    {selectedCityData?.stores.map(store => (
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

                                <div className="dp-select-store-footer">
                                    <button
                                        className={`btn-primary${selectedStoreId === null ? ' dp-select-btn' : ''}`}
                                        onClick={handleSelectStore}
                                        disabled={selectedStoreId === null}
                                    >
                                        Выбрать магазин
                                    </button>
                                </div>
                            </div>

                            {/* Правая колонка — Яндекс Карта */}
                            <div className="dp-modal-column-right">
                                {selectedCityData && mapReady && (
                                    <StoreMap
                                        stores={selectedCityData.stores}
                                        cityLat={selectedCityData.cityLat}
                                        cityLng={selectedCityData.cityLng}
                                        selectedStoreId={selectedStoreId}
                                        onStoreSelect={setSelectedStoreId}
                                    />
                                )}
                            </div>
                        </div>
                    </div>
                ) : (
                    /* ── Экран 1: список городов ── */
                    <div className="dp-modal-content" style={{ opacity: contentVisible ? 1 : 0 }}>
                        <h2 className="dp-modal-title">Выберите город</h2>
                        <div className="dp-stores-block">
                            {storesByCity.length === 0 ? (
                                <p className="dp-stores-empty">Загрузка...</p>
                            ) : storesByCity.map(cityData => (
                                <button
                                    key={cityData.cityId}
                                    className="dp-store-item dp-city-item"
                                    onClick={() => handleCityClick(cityData)}
                                >
                                    <div className="dp-store-item-info">
                                        <div className="dp-store-address">{cityData.cityName}</div>
                                        {cityData.stores.length > 1 && (
                                            <div className="dp-store-hours">
                                                {cityData.stores.length} {pluralize(cityData.stores.length, 'магазин', 'магазина', 'магазинов')}
                                            </div>
                                        )}
                                    </div>
                                    {/* Стрелка вправо для городов с несколькими магазинами */}
                                    {cityData.stores.length > 1 && (
                                        <svg className="dp-city-chevron" width="6" height="11" viewBox="0 0 6 11" fill="none">
                                            <path d="M1 1L5 5.5L1 10" stroke="#CCCCCC" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/>
                                        </svg>
                                    )}
                                </button>
                            ))}
                        </div>
                        <p className="dp-disclaimer">В зависимости от выбора<br/>будет предложен ассортимент из наличия</p>
                    </div>
                )}
            </div>
        </div>
    );
};

export default DeliveryPickupModal;

