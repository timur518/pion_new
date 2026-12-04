/**
 * CookieConsentBanner - Баннер согласия с политикой cookie
 *
 * Показывается при первом визите неавторизованного пользователя,
 * если он ранее не принимал политику (нет cookie consent_accepted).
 */

import React, { useState, useEffect } from 'react';
import CookiePolicyModal from './CookiePolicyModal';
import DataProcessingConsentModal from './DataProcessingConsentModal';
import PrivacyPolicyModal from './PrivacyPolicyModal';
import { useAuth, useCity, useStores, useStore } from '@/hooks';
import { startStoreMetrikaCounter } from '@/api/services/storeMetrika';

const CONSENT_COOKIE_NAME = 'cookie_consent_accepted';
const CONSENT_COOKIE_MAX_AGE = 365 * 24 * 60 * 60; // 1 год

const hasConsentCookie = (): boolean => {
    return document.cookie.split(';').some(c => c.trim().startsWith(`${CONSENT_COOKIE_NAME}=`));
};

const setConsentCookie = (): void => {
    document.cookie = `${CONSENT_COOKIE_NAME}=1; path=/; max-age=${CONSENT_COOKIE_MAX_AGE}; SameSite=Lax`;
};

/**
 * Инжектит аналитические скрипты (Яндекс.Метрика, Top.Mail.Ru и др.) в DOM.
 * Вызывается только после получения согласия пользователя или при авторизации.
 */
let analyticsInjected = false;
const injectAnalyticsScripts = (): void => {
    if (analyticsInjected) return;
    analyticsInjected = true;

    const scripts = (window as any).__ANALYTICS_SCRIPTS__;
    if (!scripts) return;

    const injectHtml = (html: string | null) => {
        if (!html) return;
        const container = document.createElement('div');
        container.innerHTML = html;
        // Перебираем все дочерние ноды и вставляем их в head
        Array.from(container.childNodes).forEach((node) => {
            if (node.nodeName === 'SCRIPT') {
                // Для script-тегов нужно пересоздать элемент, иначе браузер не выполнит код
                const script = document.createElement('script');
                const srcNode = node as HTMLScriptElement;
                if (srcNode.src) {
                    script.src = srcNode.src;
                    script.async = srcNode.async;
                } else {
                    script.textContent = srcNode.textContent;
                }
                // Копируем атрибуты
                Array.from(srcNode.attributes).forEach(attr => {
                    if (attr.name !== 'src' && attr.name !== 'async') {
                        script.setAttribute(attr.name, attr.value);
                    }
                });
                document.head.appendChild(script);
            } else {
                document.head.appendChild(node.cloneNode(true));
            }
        });
    };

    injectHtml(scripts.yandex_metrika_code);
};

const CookieConsentBanner: React.FC = () => {
    const { user } = useAuth();
    const { selectedCityId, selectedStoreId, isInitialized } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });
    const effectiveStoreId = selectedStoreId || (stores.length > 0 ? stores[0].id : null);
    const { store: storeDetail } = useStore(effectiveStoreId);

    const cityStores = stores.filter(store => store.city.id === selectedCityId);
    const activeStore = cityStores.find(store => store.id === selectedStoreId) ?? cityStores[0];
    const [hasConsent, setHasConsent] = useState(hasConsentCookie);
    const counterId = isInitialized && (user || hasConsent) ? activeStore?.yandex_metrika_counter_id : null;

    const [visible, setVisible] = useState(false);
    const [isClosing, setIsClosing] = useState(false);
    const [isCookiePolicyOpen, setIsCookiePolicyOpen] = useState(false);
    const [isDataProcessingConsentOpen, setIsDataProcessingConsentOpen] = useState(false);
    const [isPrivacyPolicyOpen, setIsPrivacyPolicyOpen] = useState(false);

    useEffect(() => {
        // Авторизованные или уже принявшие — запускаем скрипты сразу, баннер не показываем
        if (user || hasConsentCookie()) {
            injectAnalyticsScripts();
            return;
        }
        // Иначе показываем баннер с задержкой (чтобы попап города появился первым)
        const timer = setTimeout(() => setVisible(true), 500);
        return () => clearTimeout(timer);
    }, [user]);

    useEffect(() => {
        if (counterId) return startStoreMetrikaCounter(counterId);
    }, [counterId]);

    const handleAccept = () => {
        setConsentCookie();
        injectAnalyticsScripts();
        setHasConsent(true);
        setIsClosing(true);
        setTimeout(() => setVisible(false), 300);
    };

    if (!visible) return null;

    const storeInfo = {
        legalName: storeDetail?.legal_info?.legal_name || null,
        inn: storeDetail?.legal_info?.inn || null,
        ogrn: storeDetail?.legal_info?.ogrn || null,
        email: storeDetail?.email || null,
        phone: storeDetail?.phone || null,
    };

    return (
        <>
            <div className={`cookie-consent-banner ${isClosing ? 'closing' : ''}`}>
                <div className="cookie-consent-content">
                    <span className="cookie-consent-text">
                        Я даю{' '}
                        <button className="cookie-consent-link" onClick={() => setIsDataProcessingConsentOpen(true)}>Согласие на обработку персональных данных</button>{' '}
                        в соответствии с{' '}
                        <button className="cookie-consent-link" onClick={() => setIsPrivacyPolicyOpen(true)}>Политикой обработки персональных данных</button>{' '}и{' '}
                        <button className="cookie-consent-link" onClick={() => setIsCookiePolicyOpen(true)}>Политикой использования файлов cookie</button>.
                    </span>
                    <button className="btn-primary cookie-consent-btn" onClick={handleAccept}>
                        Ознакомлен и принимаю
                    </button>
                </div>
            </div>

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

            <PrivacyPolicyModal
                isOpen={isPrivacyPolicyOpen}
                onClose={() => setIsPrivacyPolicyOpen(false)}
                storeInfo={storeInfo}
            />
        </>
    );
};

export default CookieConsentBanner;

