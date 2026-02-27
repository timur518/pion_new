/**
 * AppLoader - Компонент для предзагрузки критичных данных
 *
 * Загружает необходимые данные до отрисовки основного приложения:
 * - Настройки
 * - Проверка авторизации
 * - Инициализация города
 *
 * Показывает красивый экран загрузки во время загрузки данных
 */

import React, { useEffect, useState } from 'react';
import { useSettings, useCities } from '@/contexts';
import { useAuth, useCity } from '@/hooks';

interface AppLoaderProps {
    children: React.ReactNode;
}

const AppLoader: React.FC<AppLoaderProps> = ({ children }) => {
    const { loading: settingsLoading } = useSettings();
    const { loading: authLoading } = useAuth();
    const { loading: citiesLoading } = useCities();
    const { isInitialized: cityInitialized } = useCity();
    const [showLoader, setShowLoader] = useState(true);
    const [fadingOut, setFadingOut] = useState(false);

    useEffect(() => {
        // Проверяем, что все критичные данные загружены
        if (!settingsLoading && !authLoading && !citiesLoading && cityInitialized) {
            // Запускаем fade-out анимацию
            const fadeTimer = setTimeout(() => setFadingOut(true), 300);
            // Убираем из DOM после завершения анимации
            const removeTimer = setTimeout(() => setShowLoader(false), 800);
            return () => {
                clearTimeout(fadeTimer);
                clearTimeout(removeTimer);
            };
        }
    }, [settingsLoading, authLoading, citiesLoading, cityInitialized]);

    return (
        <>
            {/* Прелоадер поверх контента */}
            {showLoader && (
                <div
                    className="fixed inset-0 z-50 min-h-screen flex items-center justify-center transition-opacity duration-500"
                    style={{
                        background: 'linear-gradient(45deg, #F58998, #F5CCD2)',
                        opacity: fadingOut ? 0 : 1,
                    }}
                >
                    <div className="flex flex-col items-center gap-4">
                        {/* Крутящаяся картинка */}
                        <img
                            src="/images/preloader.png"
                            alt="Загрузка"
                            className="w-24 h-24 animate-spin"
                            style={{ animationDuration: '1.5s' }}
                        />

                        {/* Текст загрузки */}
                        <p className="text-white text-base font-medium tracking-wide">Загрузка...</p>
                    </div>
                </div>
            )}

            {/* Контент рендерится сразу, но скрыт пока показывается прелоадер */}
            <div className={showLoader ? 'invisible' : 'visible'}>
                {children}
            </div>
        </>
    );
};

export default AppLoader;

