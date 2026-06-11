/**
 * BlogPage - Страница блога со списком статей
 */

import React, { useEffect } from 'react';
import { Link } from 'react-router-dom';
import { useArticles } from '@/hooks';
import { useCity } from '@/hooks';
import { Article } from '@/api/types';
import { Header, Footer, MobileHeader } from '@/components';
import { CategoriesSidebar, CartSidebar } from '@/components/blocks';
import { SEOHead } from '@/components/common';

const BlogPage: React.FC = () => {
    const { selectedCityId } = useCity();
    const { articles, loading } = useArticles(
        selectedCityId ? { city_id: selectedCityId } : undefined
    );

    // Schema.org BreadcrumbList + Blog
    useEffect(() => {
        const existingScript = document.getElementById('blog-schema');
        if (existingScript) existingScript.remove();

        const schema = [
            {
                '@context': 'https://schema.org',
                '@type': 'BreadcrumbList',
                'itemListElement': [
                    { '@type': 'ListItem', 'position': 1, 'name': 'Главная', 'item': window.location.origin },
                    { '@type': 'ListItem', 'position': 2, 'name': 'Блог', 'item': window.location.href },
                ],
            },
            {
                '@context': 'https://schema.org',
                '@type': 'Blog',
                'name': 'Блог',
                'url': window.location.href,
                'blogPost': articles.map(a => ({
                    '@type': 'BlogPosting',
                    'headline': a.title,
                    'url': `${window.location.origin}/blog/${a.slug}`,
                    ...(a.image ? { image: a.image } : {}),
                    'datePublished': a.created_at,
                })),
            },
        ];

        const script = document.createElement('script');
        script.id = 'blog-schema';
        script.type = 'application/ld+json';
        script.textContent = JSON.stringify(schema);
        document.head.appendChild(script);

        return () => {
            const s = document.getElementById('blog-schema');
            if (s) s.remove();
        };
    }, [articles]);

    return (
        <div className="app-container">
            <SEOHead title="Блог — Полезные статьи" description="Читайте полезные статьи в нашем блоге" />
            <MobileHeader />
            <Header />
            <main className="main-content">
                <div className="body-container mt-5">
                    <div className="flex gap-6">
                        <CategoriesSidebar />
                        <div className="flex-1 min-w-0 space-y-6">
                            <div className="block-container">
                                <nav className="breadcrumbs">
                                    <Link to="/" className="breadcrumb-link">❮ Назад на Главную</Link>
                                </nav>
                                <h1 className="category-title">Блог</h1>
                                <div className="category-divider" />

                                {loading ? (
                                    <div className="blog-grid">
                                        {[1, 2, 3].map(i => (
                                            <div key={i} className="blog-card-skeleton">
                                                <div className="blog-card-skeleton-image" />
                                                <div className="blog-card-skeleton-title" />
                                            </div>
                                        ))}
                                    </div>
                                ) : articles.length === 0 ? (
                                    <div className="text-center py-12">
                                        <p className="text-gray-500">Статей пока нет</p>
                                    </div>
                                ) : (
                                    <div className="blog-grid">
                                        {articles.map(article => (
                                            <ArticleCard key={article.id} article={article} />
                                        ))}
                                    </div>
                                )}
                            </div>
                            <Footer />
                        </div>
                        <CartSidebar />
                    </div>
                </div>
            </main>
        </div>
    );
};

const ArticleCard: React.FC<{ article: Article }> = ({ article }) => (
    <Link to={`/blog/${article.slug}`} className="blog-card">
        <div
            className="blog-card-image"
            style={article.image
                ? { backgroundImage: `url(${article.image})` }
                : { backgroundColor: '#f3f4f6' }
            }
        />
        <div className="blog-card-body">
            <h2 className="blog-card-title">{article.title}</h2>
            <span className="blog-card-link">Читать полностью →</span>
        </div>
    </Link>
);

export default BlogPage;
