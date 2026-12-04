/**
 * ArticlePage - Страница просмотра статьи блога
 */

import React from 'react';
import { useParams, Link, Navigate } from 'react-router-dom';
import { useArticle } from '@/hooks';
import { Header, Footer, MobileHeader } from '@/components';
import { CategoriesSidebar, CartSidebar } from '@/components/blocks';
import { SEOHead, ArticleSchema } from '@/components/common';

const ArticlePage: React.FC = () => {
    const { slug } = useParams<{ slug: string }>();
    const { article, loading, error } = useArticle(slug);

    if (!loading && (error || !article)) {
        return <Navigate to="/404" replace />;
    }

    // Чистый текст из контента для meta description
    const metaDescription = article
        ? article.content.replace(/<[^>]*>/g, '').trim().substring(0, 160)
        : undefined;

    return (
        <div className="app-container">
            <SEOHead
                title={article ? `${article.title} — Блог` : 'Блог'}
                description={metaDescription}
            />
            <ArticleSchema article={article} />
            <MobileHeader />
            <Header />
            <main className="main-content">
                <div className="body-container mt-5">
                    <div className="flex gap-6">
                        <CategoriesSidebar />
                        <div className="flex-1 min-w-0 space-y-6">
                            <div className="block-container">
                                <nav className="breadcrumbs">
                                    <Link to="/blog" className="breadcrumb-link">❮ Назад в Блог</Link>
                                </nav>

                                {loading ? (
                                    <div className="article-skeleton">
                                        <div className="article-skeleton-title" />
                                        <div className="article-skeleton-image" />
                                        <div className="article-skeleton-text" />
                                        <div className="article-skeleton-text short" />
                                    </div>
                                ) : article && (
                                    <article className="article-content">
                                        <h1 className="article-title">{article.title}</h1>

                                        {article.image && (
                                            <div className="article-cover">
                                                <img
                                                    src={article.image}
                                                    alt={article.title}
                                                    className="article-cover-img"
                                                    loading="eager"
                                                />
                                            </div>
                                        )}

                                        <div
                                            className="article-body"
                                            dangerouslySetInnerHTML={{ __html: article.content }}
                                        />

                                        {!!article.tags?.length && (
                                            <ul className="article-tags" aria-label="Теги статьи" tabIndex={0}>
                                                {article.tags.map(tag => <li key={tag}>{tag}</li>)}
                                            </ul>
                                        )}
                                    </article>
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

export default ArticlePage;
