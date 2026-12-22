/**
 * Auth Types
 * Типы для аутентификации
 */

import { BaseModel, Timestamps } from './common';

export interface User extends BaseModel, Timestamps {
    name: string;
    email: string;
    phone: string | null;
    birth_date: string | null;
    city_id: number | null;
    bonuses?: {
        balance: number;
        available_points: number;
    };
    city?: {
        id: number;
        name: string;
    };
}

export interface AuthResponse {
    message: string;
    user: User;
    token: string;
}

export interface RegisterData {
    name: string;
    email: string;
    phone?: string;
    password: string;
    password_confirmation: string;
    city_id?: number;
}

export interface LoginData {
    login: string; // email или телефон
    password: string;
}

export interface UpdateProfileData {
    birth_date?: string | null;
    name?: string;
    email?: string;
    phone?: string;
    city_id?: number;
}

export interface ChangePasswordData {
    current_password: string;
    password: string;
    password_confirmation: string;
}

