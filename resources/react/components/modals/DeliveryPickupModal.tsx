/**
 * DeliveryPickupModal - Модальное окно выбора города
 *
 * Один экран: список городов.
 * При выборе города автоматически устанавливается первый магазин.
 */

import React, { useState, useEffect, useMemo } from 'react';
import { useCities } from '@/contexts';
import { useStores, useCity } from '@/hooks';
import { Store } from '@/api/types';

interface CityData {
    cityId: number;
    cityName: string;
    stores: Store[];
}

interface DeliveryPickupModalProps {
    isOpen: boolean;
    onClose: () => void;
}

const DeliveryPickupModal: React.FC<DeliveryPickupModalProps> = ({ isOpen, onClose }) => {
    const [isClosing, setIsClosing] = useState(false);

    const { cities } = useCities();
    const { stores } = useStores();
    const { setSelectedCityId, setSelectedStoreId: setAppStoreId } = useCity();

    const storesByCity = useMemo<CityData[]>(() => {
        return cities.reduce<CityData[]>((acc, city) => {
            const cityStores = stores.filter(s => s.city.id === city.id);
            if (cityStores.length > 0) {
                acc.push({
                    cityId: city.id,
                    cityName: city.name,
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

    const handleCityClick = (cityData: CityData) => {
        // Выбираем город и первый магазин в нём
        setSelectedCityId(cityData.cityId);
        setAppStoreId(cityData.stores[0].id);
        handleClose();
    };

    if (!isOpen && !isClosing) return null;

    return (
        <div
            className={`dp-modal-overlay ${isClosing ? 'closing' : ''}`}
            onClick={handleClose}
        >
            <div
                className={`dp-modal-container ${isClosing ? 'closing' : ''}`}
                onClick={e => e.stopPropagation()}
            >
                {/* Кнопка закрыть */}
                <button onClick={handleClose} className="dp-modal-close btn-circle-35 bg-white">
                    <svg width="8" height="8" viewBox="0 0 8 8" fill="none">
                        <path d="M1 1L7 7M1 7L7 1" stroke="#737373" strokeWidth="1.5" strokeLinecap="round"/>
                    </svg>
                </button>

                <div className="dp-modal-content">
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
                                </div>
                            </button>
                        ))}
                    </div>
                    <p className="dp-disclaimer">В зависимости от выбора<br/>будет предложен ассортимент из наличия</p>
                </div>
            </div>
        </div>
    );
};

export default DeliveryPickupModal;

