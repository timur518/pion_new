/**
 * CookieConsentBanner - Баннер согласия с политикой cookie
 *
 * Показывается при первом визите неавторизованного пользователя,
 * если он ранее не принимал политику (нет cookie consent_accepted).
 */

import React, { useState, useEffect } from 'react';
import CookiePolicyModal from './CookiePolicyModal';
import { useAuth, useCity, useStores, useStore } from '@/hooks';

const CONSENT_COOKIE_NAME = 'cookie_consent_accepted';
const CONSENT_COOKIE_MAX_AGE = 365 * 24 * 60 * 60; // 1 год

const hasConsentCookie = (): boolean => {
    return document.cookie.split(';').some(c => c.trim().startsWith(`${CONSENT_COOKIE_NAME}=`));
};

const setConsentCookie = (): void => {
    document.cookie = `${CONSENT_COOKIE_NAME}=1; path=/; max-age=${CONSENT_COOKIE_MAX_AGE}; SameSite=Lax`;
};

const CookieConsentBanner: React.FC = () => {
    const { user } = useAuth();
    const { selectedCityId, selectedStoreId } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });
    const effectiveStoreId = selectedStoreId || (stores.length > 0 ? stores[0].id : null);
    const { store: storeDetail } = useStore(effectiveStoreId);

    const [visible, setVisible] = useState(false);
    const [isClosing, setIsClosing] = useState(false);
    const [isCookiePolicyOpen, setIsCookiePolicyOpen] = useState(false);

    useEffect(() => {
        // Не показываем авторизованным и тем, кто уже принял
        if (!user && !hasConsentCookie()) {
            // Небольшая задержка, чтобы попап города появился первым
            const timer = setTimeout(() => setVisible(true), 500);
            return () => clearTimeout(timer);
        }
    }, [user]);

    const handleAccept = () => {
        setConsentCookie();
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
                    <p className="cookie-consent-text">
                        Мы используем файлы cookie.
                        {' '}Они обеспечивают бесперебойную работу нашего сайта и сервисов. Для получения дополнительной информации ознакомьтесь с нашей{' '}
                        <button
                            className="cookie-consent-link"
                            onClick={() => setIsCookiePolicyOpen(true)}
                        >
                            Политикой использования файлов cookie
                        </button>.
                    </p>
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
        </>
    );
};

export default CookieConsentBanner;

