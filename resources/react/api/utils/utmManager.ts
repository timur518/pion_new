/**
 * UTM Manager
 * Утилита для работы с UTM-метками и отслеживания источников трафика
 */

import Cookies from 'js-cookie';

// Константы для имен cookies
const UTM_COOKIE_PREFIX = 'utm_';
const UTM_FIELDS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'from'] as const;
const COOKIE_EXPIRY_DAYS = 90; // Срок жизни cookies - 90 дней

export interface UtmParams {
    utm_source?: string;
    utm_medium?: string;
    utm_campaign?: string;
    utm_content?: string;
    utm_term?: string;
    from?: string;
}

/**
 * Извлекает UTM-метки из URL (query параметры)
 */
export const extractUtmFromUrl = (): UtmParams => {
    const params = new URLSearchParams(window.location.search);
    const utmParams: UtmParams = {};

    UTM_FIELDS.forEach((field) => {
        const value = params.get(field);
        if (value) {
            utmParams[field] = value;
        }
    });

    return utmParams;
};

/**
 * Сохраняет UTM-метки в cookies
 * @param utmParams - объект с UTM-метками
 */
export const saveUtmToCookies = (utmParams: UtmParams): void => {
    Object.entries(utmParams).forEach(([key, value]) => {
        if (value && UTM_FIELDS.includes(key as any)) {
            Cookies.set(`${UTM_COOKIE_PREFIX}${key}`, value, {
                expires: COOKIE_EXPIRY_DAYS,
                path: '/',
                sameSite: 'Lax',
            });
        }
    });
};

/**
 * Читает UTM-метки из cookies
 * @returns объект с UTM-метками или пустой объект, если меток нет
 */
export const getUtmFromCookies = (): UtmParams => {
    const utmParams: UtmParams = {};

    UTM_FIELDS.forEach((field) => {
        const value = Cookies.get(`${UTM_COOKIE_PREFIX}${field}`);
        if (value) {
            utmParams[field] = value;
        }
    });

    return utmParams;
};

/**
 * Очищает все UTM-метки из cookies
 */
export const clearUtmCookies = (): void => {
    UTM_FIELDS.forEach((field) => {
        Cookies.remove(`${UTM_COOKIE_PREFIX}${field}`, { path: '/' });
    });
};

/**
 * Проверяет, есть ли UTM-метки в URL
 */
export const hasUtmInUrl = (): boolean => {
    const params = new URLSearchParams(window.location.search);
    return UTM_FIELDS.some((field) => params.has(field));
};

/**
 * Автоматически сохраняет UTM-метки из URL в cookies, если они есть
 * Эта функция должна вызываться при загрузке каждой страницы
 */
export const trackUtm = (): void => {
    if (hasUtmInUrl()) {
        const utmParams = extractUtmFromUrl();
        saveUtmToCookies(utmParams);
        
        // Логирование для отладки (можно убрать в продакшене)
        console.log('[UTM Tracker] UTM-метки сохранены:', utmParams);
    }
};

