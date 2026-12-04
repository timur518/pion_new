/**
 * ArticleSchema - Компонент для Schema.org разметки статьи блога
 *
 * Генерирует JSON-LD разметку для поисковых систем (Google, Яндекс)
 * Визуально ничего не отображает
 */

import { useEffect } from 'react';
import { ArticleDetail } from '@/api/types';

interface ArticleSchemaProps {
    article: ArticleDetail | null;
}

const ArticleSchema: React.FC<ArticleSchemaProps> = ({ article }) => {
    useEffect(() => {
        if (!article) return;

        // Удаляем предыдущую разметку, если есть
        const existingScript = document.getElementById('article-schema');
        if (existingScript) {
            existingScript.remove();
        }

        // Очищаем HTML из контента для description
        const cleanContent = article.content.replace(/<[^>]*>/g, '').trim();
        const description = cleanContent.length > 200
            ? cleanContent.substring(0, 200) + '...'
            : cleanContent;

        const schema: Record<string, unknown> = {
            '@context': 'https://schema.org',
            '@type': 'BlogPosting',
            'headline': article.title,
            'description': description,
            'url': window.location.href,
            'datePublished': article.created_at,
            'dateModified': article.created_at,
            'mainEntityOfPage': {
                '@type': 'WebPage',
                '@id': window.location.href,
            },
        };

        if (article.tags?.length) {
            schema['keywords'] = article.tags;
        }

        if (article.image) {
            schema['image'] = {
                '@type': 'ImageObject',
                'url': article.image,
            };
        }

        const script = document.createElement('script');
        script.id = 'article-schema';
        script.type = 'application/ld+json';
        script.textContent = JSON.stringify(schema);
        document.head.appendChild(script);

        return () => {
            const scriptToRemove = document.getElementById('article-schema');
            if (scriptToRemove) {
                scriptToRemove.remove();
            }
        };
    }, [article]);

    return null;
};

export default ArticleSchema;
