/**
 * YandexCallbackPage - Страница обработки callback от Яндекс OAuth
 * Ловит code из query-параметров, отправляет на бэкенд, редиректит на главную
 */

import React, { useEffect, useRef } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import { useAuth } from '@/hooks';
import { CookieManager } from '@/api/utils/cookieManager';

const YandexCallbackPage: React.FC = () => {
    const [searchParams] = useSearchParams();
    const navigate = useNavigate();
    const { loginWithYandex } = useAuth();
    const processedRef = useRef(false);

    useEffect(() => {
        const code = searchParams.get('code');
        const error = searchParams.get('error');

        if (!code || processedRef.current) {
            if (!code) {
                navigate('/', { replace: true });
            }
            if (error) {
                console.error('Yandex OAuth Error:', error);
                navigate('/', { replace: true });
            }
            return;
        }

        processedRef.current = true;
        window.history.replaceState(null, '', window.location.pathname);

        const cityId = CookieManager.getCityId();
        loginWithYandex(code, cityId)
            .then(() => {
                navigate('/', { replace: true });
            })
            .catch((err: any) => {
                console.error('Yandex login failed:', err);
                
                // Проверяем, истек ли код (код имеет TTL 10 минут)
                const isCodeExpired = err.message?.includes('Code has expired') || 
                                     err.response?.data?.message?.includes('Code has expired');
                
                // Перенаправляем на главную, очищая параметры, чтобы код не переиспользовался
                navigate('/', { replace: true });
            });
    }, [searchParams, loginWithYandex, navigate]);

    return (
        <div style={{
            display: 'flex',
            justifyContent: 'center',
            alignItems: 'center',
            height: '100vh',
            fontSize: '16px',
            color: '#737373',
        }}>
            Авторизация через Яндекс...
        </div>
    );
};

export default YandexCallbackPage;
