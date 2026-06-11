/**
 * Article Service
 * Сервис для работы с блогом
 */

import apiClient from '../config/apiClient';
import { API_ENDPOINTS } from '../config/apiConfig';
import { ApiResponse, Article, ArticleDetail, ArticleParams } from '../types';

export const articleService = {
    /**
     * Получить список статей
     */
    async getArticles(params?: ArticleParams): Promise<Article[]> {
        const response = await apiClient.get<ApiResponse<Article[]>>(
            API_ENDPOINTS.ARTICLES,
            { params }
        );
        return response.data.data;
    },

    /**
     * Получить статью по slug
     */
    async getArticle(slug: string): Promise<ArticleDetail> {
        const response = await apiClient.get<ApiResponse<ArticleDetail>>(
            API_ENDPOINTS.ARTICLE_DETAIL(slug)
        );
        return response.data.data;
    },
};
