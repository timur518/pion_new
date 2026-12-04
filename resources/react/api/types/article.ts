/**
 * Article Types
 * Типы для статей блога
 */

import { BaseModel } from './common';

export interface Article extends BaseModel {
    title: string;
    slug: string;
    image: string | null;
    city_id: number | null;
    created_at: string;
}

export interface ArticleDetail extends Article {
    content: string;
    tags: string[];
}

export interface ArticleParams {
    city_id?: number;
}
