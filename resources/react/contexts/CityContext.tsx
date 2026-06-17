/**
 * CityContext - Контекст для управления выбранным городом
 */

import React, { createContext, useState, useEffect, useRef, ReactNode, useContext } from 'react';
import { useSearchParams } from 'react-router-dom';
import { useCities } from './CitiesContext';
import { CookieManager } from '@/api/utils/cookieManager';
import { AuthContext } from './AuthContext';
import { authService } from '@/api/services';

const STORE_STORAGE_KEY = 'pionflo_selected_store_id';
const STORE_CITY_STORAGE_KEY = 'pionflo_selected_store_city_id';

// Захватываем pathname до того, как React Router успеет его изменить через <Navigate>.
// К моменту загрузки городов URL уже может быть "/" (из-за route path="*"),
// поэтому читаем window.location.pathname один раз при импорте модуля.
const INITIAL_PATHNAME = window.location.pathname;

interface CityContextType {
    selectedCityId: number | null;
    setSelectedCityId: (cityId: number) => void;
    selectedStoreId: number | null;
    setSelectedStoreId: (storeId: number | null) => void;
    isInitialized: boolean;
    needsCitySelection: boolean;
    dismissCitySelection: () => void;
}

export const CityContext = createContext<CityContextType | undefined>(undefined);

interface CityProviderProps {
    children: ReactNode;
}

export const CityProvider: React.FC<CityProviderProps> = ({ children }) => {
    const { cities, loading: citiesLoading } = useCities();
    const [searchParams, setSearchParams] = useSearchParams();
    const [selectedCityId, setSelectedCityId] = useState<number | null>(null);
    const [selectedStoreId, setSelectedStoreId] = useState<number | null>(() => {
        const saved = localStorage.getItem(STORE_STORAGE_KEY);
        return saved ? parseInt(saved, 10) : null;
    });
    const [isInitialized, setIsInitialized] = useState(false);
    const [needsCitySelection, setNeedsCitySelection] = useState(false);
    const authContext = useContext(AuthContext);
    // Отслеживаем user.id чтобы детектировать логин (null → id)
    const prevUserIdRef = useRef<number | null | undefined>(undefined);

    // Инициализация города из разных источников (приоритет: URL > профиль > cookies > первый город)
    useEffect(() => {
        // Ждем загрузки городов
        if (citiesLoading || cities.length === 0) {
            return;
        }

        // Ждем загрузки AuthContext
        if (!authContext) {
            return;
        }

        // Если AuthContext еще загружается, ждем
        if (authContext.loading) {
            return;
        }

        // Если уже инициализирован, не инициализируем повторно
        if (isInitialized) {
            return;
        }

        const initializeCity = () => {
            const cityParam = searchParams.get('city');
            let selectedCity: number | null = null;
            let cityFromSlug = false;

            // 0. Наивысший приоритет: slug города в начальном pathname
            // Используем INITIAL_PATHNAME, т.к. к этому моменту <Navigate path="*"> уже мог изменить URL на "/"
            const slugMatch = INITIAL_PATHNAME.match(/^\/([a-z0-9-]+)\/?$/);
            const citySlug = slugMatch ? slugMatch[1] : null;

            if (citySlug) {
                const cityBySlug = cities.find(c => c.slug === citySlug);
                if (cityBySlug) {
                    selectedCity = cityBySlug.id;
                    cityFromSlug = true;
                }
            }

            // 1. Приоритет: параметр в URL
            if (!selectedCity && cityParam) {
                const cityId = parseInt(cityParam, 10);
                const cityExists = cities.find(c => c.id === cityId);

                if (cityExists) {
                    selectedCity = cityId;
                }
            }

            // 2. Если пользователь авторизован, берем город из профиля
            if (!selectedCity && authContext.user?.city_id) {
                const cityExists = cities.find(c => c.id === authContext.user.city_id);

                if (cityExists) {
                    selectedCity = authContext.user.city_id;
                }
            }

            // 3. Если пользователь не авторизован, берем из cookies
            if (!selectedCity && !authContext.user) {
                const cookieCityId = CookieManager.getCityId();

                if (cookieCityId) {
                    const cityExists = cities.find(c => c.id === cookieCityId);

                    if (cityExists) {
                        selectedCity = cookieCityId;
                    }
                }
            }

            // 4. По умолчанию выбираем Казань, или первый город если Казань не найдена
            if (!selectedCity) {
                const defaultCity = cities.find(c => c.id === 1283) || cities[0];
                selectedCity = defaultCity.id;
                // Первый визит: пользователь не авторизован, нет куки, нет city в URL и нет slug
                // Не показываем попап если URL — страница товара (/:categorySlug/:productId),
                // т.к. ProductPage сам определит город из товара
                const isProductPage = /^\/[^/]+\/[0-9]+\/?$/.test(INITIAL_PATHNAME);
                if (!authContext.user && !cityParam && !cityFromSlug && !isProductPage) {
                    setNeedsCitySelection(true);
                }
            }

            // Если город из URL (slug или параметр) отличается от города сохранённого магазина — сбрасываем магазин
            if (cityFromSlug || cityParam) {
                const savedStoreCityId = localStorage.getItem(STORE_CITY_STORAGE_KEY);
                if (savedStoreCityId && parseInt(savedStoreCityId, 10) !== selectedCity) {
                    setSelectedStoreId(null);
                    localStorage.removeItem(STORE_STORAGE_KEY);
                    localStorage.removeItem(STORE_CITY_STORAGE_KEY);
                }
            }

            // Устанавливаем выбранный город
            setSelectedCityId(selectedCity);
            setIsInitialized(true);

            // Всегда сохраняем город в cookies (и для авторизованных тоже — backup на случай логаута)
            CookieManager.setCityId(selectedCity);

            // Если город определён из URL (slug или параметр) и пользователь авторизован —
            // синхронизируем профиль, чтобы при перезагрузке город не прыгнул обратно
            if ((cityFromSlug || cityParam) && authContext.user && authContext.user.city_id !== selectedCity) {
                authContext.updateProfile({ city_id: selectedCity }).catch(err => {
                    console.error('Ошибка синхронизации города из URL в профиль:', err);
                });
            }

            // URL уже будет очищен роутом path="*" → <Navigate to="/" replace />
        };

        initializeCity();
    }, [cities, citiesLoading, searchParams, authContext, authContext?.loading, authContext?.user, isInitialized]);

    // При логине: синхронизируем текущий город в профиль пользователя
    // Это предотвращает рассинхрон: пользователь выбрал Ижевск, залогинился (в профиле Казань) → город прыгает
    useEffect(() => {
        if (!isInitialized || !selectedCityId) return;

        const prevUserId = prevUserIdRef.current;
        const currentUserId = authContext?.user?.id ?? null;

        prevUserIdRef.current = currentUserId;

        // Пропускаем первый трекинг (ещё не знаем предыдущее значение)
        if (prevUserId === undefined) return;

        // Детектируем логин: было null, стало user id
        if (prevUserId === null && currentUserId !== null) {
            // Синхронизируем cookie
            CookieManager.setCityId(selectedCityId);

            // Обновляем город в профиле пользователя на тот что сейчас выбран в UI
            if (authContext?.user && authContext.user.city_id !== selectedCityId) {
                authContext.updateProfile({ city_id: selectedCityId }).catch(err => {
                    console.error('Ошибка синхронизации города при логине:', err);
                });
            }
        }
    }, [authContext?.user?.id, isInitialized, selectedCityId]);

    // Обновляем город при изменении пользователем
    const handleSetSelectedCityId = async (cityId: number) => {
        // Если сменился город — сбрасываем выбранный магазин
        if (cityId !== selectedCityId) {
            setSelectedStoreId(null);
            localStorage.removeItem(STORE_STORAGE_KEY);
            localStorage.removeItem(STORE_CITY_STORAGE_KEY);
        }

        setSelectedCityId(cityId);

        // Обновляем URL параметр
        const newParams = new URLSearchParams(searchParams);
        newParams.set('city', cityId.toString());
        setSearchParams(newParams);

        // Всегда сохраняем в cookies (единый источник правды для всех сценариев)
        CookieManager.setCityId(cityId);

        // Для авторизованных — дополнительно обновляем профиль
        if (authContext?.user) {
            try {
                await authContext.updateProfile({ city_id: cityId });
            } catch (error) {
                console.error('Ошибка обновления города в профиле:', error);
            }
        }
    };

    // Устанавливаем выбранный магазин и сохраняем в localStorage
    const handleSetSelectedStoreId = (storeId: number | null) => {
        setSelectedStoreId(storeId);
        if (storeId === null) {
            localStorage.removeItem(STORE_STORAGE_KEY);
            localStorage.removeItem(STORE_CITY_STORAGE_KEY);
        } else {
            localStorage.setItem(STORE_STORAGE_KEY, String(storeId));
            // Сохраняем city_id магазина, чтобы при инициализации из URL
            // можно было проверить принадлежность магазина к городу
            if (selectedCityId) {
                localStorage.setItem(STORE_CITY_STORAGE_KEY, String(selectedCityId));
            }
        }
    };

    // Сбросить флаг необходимости выбора города (например, когда город определён из товара)
    const dismissCitySelection = () => {
        setNeedsCitySelection(false);
    };

    return (
        <CityContext.Provider value={{
            selectedCityId,
            setSelectedCityId: handleSetSelectedCityId,
            selectedStoreId,
            setSelectedStoreId: handleSetSelectedStoreId,
            isInitialized,
            needsCitySelection,
            dismissCitySelection,
        }}>
            {children}
        </CityContext.Provider>
    );
};

