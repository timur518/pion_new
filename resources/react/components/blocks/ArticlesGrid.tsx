/**
 * ArticlesGrid - Блок вывода карточек статей из блога
 * Отображает статьи в 4 колонки с горизонтальной каруселью (drag scroll)
 * Карусель не активируется если статей <= 4
 */

import React, { useRef, useState, useEffect, useCallback } from 'react';
import { Link } from 'react-router-dom';
import { useArticles, useCity } from '@/hooks';
import { Article } from '@/api/types';

interface ArticlesGridProps {
    /** Заголовок блока */
    title?: string;
    /** Количество статей */
    limit?: number;
    /** Показывать кнопку "Смотреть все" */
    showViewAll?: boolean;
}

const ArticlesGrid: React.FC<ArticlesGridProps> = ({
    title = 'Блог',
    limit = 8,
    showViewAll = false,
}) => {
    const { selectedCityId } = useCity();
    const { articles, loading } = useArticles(
        selectedCityId ? { city_id: selectedCityId } : undefined
    );

    const trackRef = useRef<HTMLDivElement>(null);
    const [isDragging, setIsDragging] = useState(false);
    const [startX, setStartX] = useState(0);
    const [scrollLeft, setScrollLeft] = useState(0);
    const [dragMoved, setDragMoved] = useState(false);
    const [isCarouselNeeded, setIsCarouselNeeded] = useState(false);

    const displayArticles = articles.slice(0, limit);

    // Проверяем нужна ли карусель (больше 4 статей)
    useEffect(() => {
        setIsCarouselNeeded(displayArticles.length > 4);
    }, [displayArticles.length]);

    const handleMouseDown = useCallback((e: React.MouseEvent) => {
        if (!isCarouselNeeded || !trackRef.current) return;
        setIsDragging(true);
        setDragMoved(false);
        setStartX(e.pageX - trackRef.current.offsetLeft);
        setScrollLeft(trackRef.current.scrollLeft);
    }, [isCarouselNeeded]);

    const handleMouseMove = useCallback((e: React.MouseEvent) => {
        if (!isDragging || !trackRef.current) return;
        e.preventDefault();
        const x = e.pageX - trackRef.current.offsetLeft;
        const walk = (x - startX) * 1.5;
        if (Math.abs(walk) > 5) setDragMoved(true);
        trackRef.current.scrollLeft = scrollLeft - walk;
    }, [isDragging, startX, scrollLeft]);

    const handleMouseUp = useCallback(() => {
        setIsDragging(false);
    }, []);

    const handleTouchStart = useCallback((e: React.TouchEvent) => {
        if (!isCarouselNeeded || !trackRef.current) return;
        setIsDragging(true);
        setDragMoved(false);
        setStartX(e.touches[0].pageX - trackRef.current.offsetLeft);
        setScrollLeft(trackRef.current.scrollLeft);
    }, [isCarouselNeeded]);

    const handleTouchMove = useCallback((e: React.TouchEvent) => {
        if (!isDragging || !trackRef.current) return;
        const x = e.touches[0].pageX - trackRef.current.offsetLeft;
        const walk = (x - startX) * 1.5;
        if (Math.abs(walk) > 5) setDragMoved(true);
        trackRef.current.scrollLeft = scrollLeft - walk;
    }, [isDragging, startX, scrollLeft]);

    const handleTouchEnd = useCallback(() => {
        setIsDragging(false);
    }, []);

    const handleClickCapture = useCallback((e: React.MouseEvent) => {
        if (dragMoved) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, [dragMoved]);

    if (loading) {
        return (
            <section className="block-container">
                <div className="products-grid-header">
                    <h2 className="products-grid-title-inline">{title}</h2>
                </div>
                <div className="articles-carousel-track" style={{ display: 'flex', gap: '10px' }}>
                    {Array.from({ length: 4 }, (_, i) => (
                        <div key={i} className="article-card-skeleton">
                            <div className="article-card-skeleton-image"></div>
                            <div className="article-card-skeleton-title"></div>
                        </div>
                    ))}
                </div>
            </section>
        );
    }

    if (displayArticles.length === 0) return null;

    return (
        <section className="block-container">
            <div className="products-grid-header">
                <h2 className="products-grid-title-inline">{title}</h2>
                {showViewAll && displayArticles.length > 0 && (
                    <Link to="/blog" className="view-all-button">
                        Показать все
                    </Link>
                )}
            </div>

            <div
                ref={trackRef}
                className={`articles-carousel-track${isCarouselNeeded ? ' scrollable' : ''}${isDragging ? ' dragging' : ''}`}
                onMouseDown={handleMouseDown}
                onMouseMove={handleMouseMove}
                onMouseUp={handleMouseUp}
                onMouseLeave={handleMouseUp}
                onTouchStart={handleTouchStart}
                onTouchMove={handleTouchMove}
                onTouchEnd={handleTouchEnd}
                onClickCapture={handleClickCapture}
            >
                {displayArticles.map((article) => (
                    <Link
                        key={article.id}
                        to={`/blog/${article.slug}`}
                        className="article-card"
                        draggable={false}
                    >
                        <div className="article-card-image-container">
                            {article.image ? (
                                <img
                                    src={article.image}
                                    alt={article.title}
                                    className="article-card-image"
                                    loading="lazy"
                                    draggable={false}
                                />
                            ) : (
                                <div className="article-card-image-placeholder">📝</div>
                            )}
                        </div>
                        <div className="article-card-info">
                            <h3 className="product-name">{article.title}</h3>
                        </div>
                    </Link>
                ))}
            </div>
        </section>
    );
};

export default ArticlesGrid;
