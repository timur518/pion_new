/**
 * useArticles Hook
 * Хук для работы со статьями блога
 */

import { useState, useEffect } from 'react';
import { articleService } from '@/api/services';
import { Article, ArticleDetail, ArticleParams } from '@/api/types';

export const useArticles = (params?: ArticleParams) => {
    const [articles, setArticles] = useState<Article[]>([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        const fetchArticles = async () => {
            try {
                setLoading(true);
                const data = await articleService.getArticles(params);
                setArticles(data);
                setError(null);
            } catch (err: any) {
                setError(err.message || 'Ошибка загрузки статей');
            } finally {
                setLoading(false);
            }
        };

        fetchArticles();
    }, [params?.city_id]);

    return { articles, loading, error };
};

export const useArticle = (slug: string | undefined) => {
    const [article, setArticle] = useState<ArticleDetail | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (!slug) return;

        const fetchArticle = async () => {
            try {
                setLoading(true);
                const data = await articleService.getArticle(slug);
                setArticle(data);
                setError(null);
            } catch (err: any) {
                setError(err.message || 'Ошибка загрузки статьи');
            } finally {
                setLoading(false);
            }
        };

        fetchArticle();
    }, [slug]);

    return { article, loading, error };
};
