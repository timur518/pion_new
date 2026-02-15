/**
 * Tag Types
 * Типы для тегов
 */

import { BaseModel } from './common';

export interface Tag extends BaseModel {
    name: string;
    color: string;
    image: string | null;
    sort_order: number;
    is_active: boolean;
    is_occasion: boolean;
}

export interface TagParams {
    include_inactive?: boolean;
}

