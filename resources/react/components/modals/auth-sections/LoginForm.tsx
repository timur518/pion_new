/**
 * LoginForm - Форма авторизации
 */

import React, { useState } from 'react';
import { useAuth } from '@/hooks';
import { authService } from '@/api/services';

interface LoginFormProps {
    onClose: () => void;
    onSwitchToRegister: () => void;
    onSwitchToForgotPassword: () => void;
    onSuccess: () => void;
}

const LoginForm: React.FC<LoginFormProps> = ({
    onClose,
    onSwitchToRegister,
    onSwitchToForgotPassword,
    onSuccess,
}) => {
    const { login, loading, error, clearError } = useAuth();
    const [formData, setFormData] = useState({
        login: '',
        password: '',
    });

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            await login(formData);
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

    return (
        <div className="profile-modal-container hide-scrollbar">
            {/* Шапка */}
            <div className="profile-modal-header profile-modal-header-profile">
                <h2 className="profile-modal-title">Войти в профиль</h2>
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
                    {/* Поле Email или телефон */}
                    <div className="auth-form-field">
                        <label className="auth-form-label form-label">Эл. почта или телефон</label>
                        <input
                            type="text"
                            name="login"
                            value={formData.login}
                            onChange={handleChange}
                            className="auth-form-input input-field"
                            required
                        />
                    </div>

                    {/* Поле Пароль */}
                    <div className="auth-form-field">
                        <div className="auth-form-label-row">
                            <label className="auth-form-label form-label">Пароль</label>
                            <button
                                type="button"
                                onClick={() => {
                                    clearError();
                                    onSwitchToForgotPassword();
                                }}
                                className="auth-form-forgot-link"
                            >
                                Забыли пароль?
                            </button>
                        </div>
                        <input
                            type="password"
                            name="password"
                            value={formData.password}
                            onChange={handleChange}
                            className="auth-form-input input-field"
                            required
                        />
                    </div>
                </div>

                {/* Ошибка */}
                {error && (
                    <div className="auth-form-error error-message">
                        {error}
                    </div>
                )}

                {/* Кнопка входа */}
                <button
                    type="submit"
                    disabled={loading}
                    className="auth-form-submit btn-primary"
                >
                    {loading ? 'Вход...' : 'Войти'}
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

                {/* Переключение на регистрацию */}
                <div className="auth-form-switch">
                    <span className="auth-form-switch-text">
                        Нет аккаунта?<br />
                        <button
                            type="button"
                            onClick={() => {
                                clearError();
                                onSwitchToRegister();
                            }}
                            className="auth-form-switch-link"
                        >
                            Зарегистрироваться
                        </button>
                    </span>
                </div>
            </form>
        </div>
    );
};

export default LoginForm;

