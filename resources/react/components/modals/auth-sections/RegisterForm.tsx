/**
 * RegisterForm - Форма регистрации
 */

import React, { useState } from 'react';
import { useAuth, useCity, useStores, useStore } from '@/hooks';
import { authService } from '@/api/services';
import { PrivacyPolicyModal, CookiePolicyModal, DataProcessingConsentModal } from '@/components/modals/legal-modals';

interface RegisterFormProps {
    onBack: () => void;
    onClose: () => void;
    onSwitchToLogin: () => void;
    onSuccess: () => void;
}

const RegisterForm: React.FC<RegisterFormProps> = ({
    onBack,
    onClose,
    onSwitchToLogin,
    onSuccess,
}) => {
    const { register, loading, error, clearError } = useAuth();
    const { selectedCityId, selectedStoreId } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });
    const effectiveStoreId = selectedStoreId || (stores.length > 0 ? stores[0].id : null);
    const { store: storeDetail } = useStore(effectiveStoreId);

    const [consentChecked, setConsentChecked] = useState(false);
    const [isPrivacyPolicyOpen, setIsPrivacyPolicyOpen] = useState(false);
    const [isCookiePolicyOpen, setIsCookiePolicyOpen] = useState(false);
    const [isDataProcessingConsentOpen, setIsDataProcessingConsentOpen] = useState(false);

    const [formData, setFormData] = useState({
        name: '',
        phone: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            await register({
                ...formData,
                city_id: selectedCityId || undefined,
            });
            onSuccess();
        } catch (err) {
            // Ошибка обрабатывается в хуке
        }
    };

    const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        setFormData({
            ...formData,
            [e.target.name]: e.target.value,
        });
    };

    // Форматирование телефона
    const formatPhone = (value: string) => {
        // Удаляем все нецифровые символы
        const cleaned = value.replace(/\D/g, '');

        // Применяем маску +7(999)999-99-99
        let formatted = '+7';
        if (cleaned.length > 1) {
            formatted += '(' + cleaned.substring(1, 4);
        }
        if (cleaned.length >= 5) {
            formatted += ')' + cleaned.substring(4, 7);
        }
        if (cleaned.length >= 8) {
            formatted += '-' + cleaned.substring(7, 9);
        }
        if (cleaned.length >= 10) {
            formatted += '-' + cleaned.substring(9, 11);
        }

        return formatted;
    };

    const handlePhoneChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const formatted = formatPhone(e.target.value);
        setFormData({
            ...formData,
            phone: formatted,
        });
    };

    const storeInfo = {
        legalName: storeDetail?.legal_info?.legal_name || null,
        inn: storeDetail?.legal_info?.inn || null,
        ogrn: storeDetail?.legal_info?.ogrn || null,
        email: storeDetail?.email || null,
        phone: storeDetail?.phone || null,
    };

    return (
        <div className="profile-section-container profile-section-container-tall hide-scrollbar">
            {/* Шапка */}
            <div className="profile-modal-header">
                <button onClick={() => {
                    clearError();
                    onBack();
                }} className="profile-section-back btn-circle-35 bg-white">
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                        <path d="M8 2L4 6L8 10" stroke="#222222" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/>
                    </svg>
                </button>
                <h2 className="profile-modal-title">Регистрация</h2>
                <button onClick={onClose} className="profile-modal-close btn-circle-35 bg-white">
                    <svg width="8" height="8" viewBox="0 0 8 8" fill="none">
                        <path d="M1 1L7 7M1 7L7 1" stroke="#737373" strokeWidth="1.5" strokeLinecap="round"/>
                    </svg>
                </button>
            </div>

            {/* Форма */}
            <form onSubmit={handleSubmit} className="auth-form">
                {/* Белый блок с полями */}
                <div className="auth-form-fields white-block">
                    {/* Имя */}
                    <div className="auth-form-field">
                        <label className="auth-form-label form-label">Имя</label>
                        <input
                            type="text"
                            name="name"
                            value={formData.name}
                            onChange={handleChange}
                            className="auth-form-input input-field"
                            required
                        />
                    </div>

                    {/* Телефон */}
                    <div className="auth-form-field">
                        <label className="auth-form-label form-label">Телефон</label>
                        <input
                            type="tel"
                            name="phone"
                            value={formData.phone}
                            onChange={handlePhoneChange}
                            className="auth-form-input input-field"
                            placeholder="+7(999)999-99-99"
                            required
                        />
                    </div>

                    {/* Email */}
                    <div className="auth-form-field">
                        <label className="auth-form-label form-label">Электронная почта</label>
                        <input
                            type="email"
                            name="email"
                            value={formData.email}
                            onChange={handleChange}
                            className="auth-form-input input-field"
                            required
                        />
                    </div>

                    {/* Пароль */}
                    <div className="auth-form-field">
                        <label className="auth-form-label form-label">Пароль</label>
                        <input
                            type="password"
                            name="password"
                            value={formData.password}
                            onChange={handleChange}
                            className="auth-form-input input-field"
                            required
                        />
                    </div>

                    {/* Подтверждение пароля */}
                    <div className="auth-form-field">
                        <label className="auth-form-label form-label">Подтверждение пароля</label>
                        <input
                            type="password"
                            name="password_confirmation"
                            value={formData.password_confirmation}
                            onChange={handleChange}
                            className="auth-form-input input-field"
                            required
                        />
                    </div>
                </div>

                {/* Чекбокс согласия */}
                <label className="auth-form-consent-label">
                    <input
                        type="checkbox"
                        checked={consentChecked}
                        onChange={(e) => setConsentChecked(e.target.checked)}
                        className="checkout-checkbox"
                    />
                    <span className="auth-form-consent-text">
                        Я соглашаюсь на <button type="button" className="cookie-consent-link" onClick={() => setIsDataProcessingConsentOpen(true)}>обработку персональных данных</button> и с <button type="button" className="cookie-consent-link" onClick={() => setIsPrivacyPolicyOpen(true)}>политикой конфиденциальности</button> и <button type="button" className="cookie-consent-link" onClick={() => setIsCookiePolicyOpen(true)}>политикой использования файлов cookie</button>
                    </span>
                </label>

                {/* Ошибка */}
                {error && (
                    <div className="auth-form-error error-message">
                        {error}
                    </div>
                )}

                {/* Кнопка регистрации */}
                <button
                    type="submit"
                    disabled={loading || !consentChecked}
                    className="auth-form-submit btn-primary"
                >
                    {loading ? 'Регистрация...' : 'Зарегистрироваться'}
                </button>

                {/* Разделитель */}
                <div className="auth-form-divider">
                    <span className="auth-form-divider-line"></span>
                    <span className="auth-form-divider-text">или</span>
                    <span className="auth-form-divider-line"></span>
                </div>

                {/* Кнопка Яндекс */}
                <button
                    type="button"
                    className="auth-form-yandex-btn"
                    onClick={async () => {
                        try {
                            const url = await authService.getYandexAuthUrl();
                            window.location.href = url;
                        } catch (err) {
                            // Ошибка обрабатывается в interceptor
                        }
                    }}
                >
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="12" cy="12" r="11" fill="#FC3F1D"/>
                        <path d="M13.32 7.666h-.924c-1.694 0-2.585.858-2.585 2.123 0 1.43.616 2.09 1.893 2.981l1.056.726-3.014 4.504H7.718l2.75-4.043C9.2 13.018 8.283 11.907 8.283 10.009c0-2.354 1.628-3.897 4.112-3.897H15.5V18h-2.18V7.666z" fill="#FFFFFF"/>
                    </svg>
                    Войти через Яндекс ID
                </button>

                {/* Переключение на вход */}
                <div className="auth-form-switch">
                    <span className="auth-form-switch-text">
                        Уже зарегистрированы?<br />
                        <button
                            type="button"
                            onClick={() => {
                                clearError();
                                onSwitchToLogin();
                            }}
                            className="auth-form-switch-link"
                        >
                            Войти
                        </button>
                    </span>
                </div>
            </form>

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

export default RegisterForm;

