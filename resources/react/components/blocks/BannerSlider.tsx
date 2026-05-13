/**
 * BannerSlider - Двухколоночный блок баннеров
 *
 * Левая колонка (1/3): banners[0] и banners[1] — статичны, не листаются
 * Правая колонка (2/3): слайдер banners[2+] с transform-навигацией и drag-поддержкой
 * Фильтруется по выбранному городу
 * Поддерживает кликабельные ссылки с плавным переходом
 */

import React, { useState, useRef, useEffect, useCallback, useMemo } from 'react';
import { useNavigate } from 'react-router-dom';
import { useBanners, useCity, useStores } from '@/hooks';
import { Banner } from '@/api/types';

const BannerSlider: React.FC = () => {
    const navigate = useNavigate();
    const { selectedCityId } = useCity();
    const { banners, loading, error } = useBanners({ city_id: selectedCityId || undefined });
    const { stores } = useStores({ city_id: selectedCityId || undefined });

    // Получаем данные бегущей строки из первого магазина города, где marquee активна
    const marqueeData = useMemo(() => {
        const activeStore = stores.find(s => s.marquee_active && s.marquee_text);
        if (!activeStore) return null;
        return { text: activeStore.marquee_text!, link: activeStore.marquee_link };
    }, [stores]);
    const [currentIndex, setCurrentIndex] = useState(0);
    const [dragOffset, setDragOffset] = useState(0);

    // Refs для drag — избегаем stale closures в глобальных обработчиках
    const isDraggingRef = useRef(false);
    const startXRef = useRef(0);
    const dragOffsetRef = useRef(0);
    const hasDraggedRef = useRef(false);

    // Мобильный нативный скролл
    const mobileScrollRef = useRef<HTMLDivElement>(null);
    const [mobileCurrentIndex, setMobileCurrentIndex] = useState(0);

    const staticBanners = banners.slice(0, 2);
    const sliderBanners = banners.slice(2);
    const maxIndex = Math.max(0, sliderBanners.length - 1);

    // Клик на баннер — игнорируем если был драг
    const handleBannerClick = (banner: Banner) => {
        if (hasDraggedRef.current) {
            hasDraggedRef.current = false;
            return;
        }
        if (banner.link_url) {
            navigate(banner.link_url);
        }
    };

    const handlePrev = () => setCurrentIndex(i => Math.max(0, i - 1));
    const handleNext = () => setCurrentIndex(i => Math.min(maxIndex, i + 1));

    // Mouse drag
    const handleMouseDown = (e: React.MouseEvent) => {
        isDraggingRef.current = true;
        hasDraggedRef.current = false;
        startXRef.current = e.clientX;
        dragOffsetRef.current = 0;
    };

    const handleMouseMove = (e: React.MouseEvent) => {
        if (!isDraggingRef.current) return;
        const offset = e.clientX - startXRef.current;
        if (Math.abs(offset) > 5) hasDraggedRef.current = true;
        dragOffsetRef.current = offset;
        setDragOffset(offset);
    };

    // Touch drag
    const handleTouchStart = (e: React.TouchEvent) => {
        isDraggingRef.current = true;
        hasDraggedRef.current = false;
        startXRef.current = e.touches[0].clientX;
        dragOffsetRef.current = 0;
    };

    const handleTouchMove = (e: React.TouchEvent) => {
        if (!isDraggingRef.current) return;
        const offset = e.touches[0].clientX - startXRef.current;
        if (Math.abs(offset) > 5) hasDraggedRef.current = true;
        dragOffsetRef.current = offset;
        setDragOffset(offset);
    };

    // Завершение драга: определяем направление и листаем или возвращаем
    const handleDragEnd = useCallback(() => {
        if (!isDraggingRef.current) return;
        isDraggingRef.current = false;
        const offset = dragOffsetRef.current;
        if (offset < -60) {
            setCurrentIndex(i => Math.min(maxIndex, i + 1));
        } else if (offset > 60) {
            setCurrentIndex(i => Math.max(0, i - 1));
        }
        setDragOffset(0);
        dragOffsetRef.current = 0;
    }, [maxIndex]);

    // Глобальные обработчики mouseup / touchend
    useEffect(() => {
        document.addEventListener('mouseup', handleDragEnd);
        document.addEventListener('touchend', handleDragEnd);
        return () => {
            document.removeEventListener('mouseup', handleDragEnd);
            document.removeEventListener('touchend', handleDragEnd);
        };
    }, [handleDragEnd]);

    // Мобильный скролл: обновляем текущий индекс
    const handleMobileScroll = () => {
        if (!mobileScrollRef.current) return;
        const container = mobileScrollRef.current;
        const newIndex = Math.round(container.scrollLeft / container.clientWidth);
        setMobileCurrentIndex(Math.min(Math.max(0, newIndex), banners.length - 1));
    };

    const scrollMobileTo = (index: number) => {
        setMobileCurrentIndex(index);
        if (mobileScrollRef.current) {
            mobileScrollRef.current.scrollTo({ left: mobileScrollRef.current.clientWidth * index, behavior: 'smooth' });
        }
    };

    if (loading) {
        return (
            <div className="block-container banner-carousel">
                <div className="banner-mobile-container">
                    <div className="banner-mobile-skeleton" />
                </div>
                <div className="banner-layout">
                    <div className="banner-left-col">
                        <div className="banner-static-item banner-skeleton-item" />
                        <div className="banner-static-item banner-skeleton-item" />
                    </div>
                    <div className="banner-right-col banner-skeleton-item" />
                </div>
            </div>
        );
    }

    if (error || banners.length === 0) {
        return null;
    }

    return (
        <div className="block-container banner-carousel">
            {/* Мобильный слайдер: все баннеры, нативный скролл — виден только на мобильных */}
            <div className="banner-mobile-container">
                <div
                    ref={mobileScrollRef}
                    className="banner-mobile-scroll"
                    onScroll={handleMobileScroll}
                >
                    {banners.map((banner) => (
                        <div
                            key={banner.id}
                            className={`banner-mobile-item${banner.link_url ? ' banner-item-clickable' : ''}`}
                            onClick={() => handleBannerClick(banner)}
                            role={banner.link_url ? 'link' : undefined}
                            tabIndex={banner.link_url ? 0 : undefined}
                            onKeyDown={(e) => {
                                if (banner.link_url && (e.key === 'Enter' || e.key === ' ')) {
                                    e.preventDefault();
                                    handleBannerClick(banner);
                                }
                            }}
                        >
                            <div className="banner-image-wrapper">
                                <img src={banner.image} alt={banner.name} className="banner-image" draggable={false} />
                                <div className="banner-title">{banner.name}</div>
                            </div>
                        </div>
                    ))}
                </div>
                {banners.length > 1 && (
                    <div className="banner-pagination">
                        {banners.map((_, index) => (
                            <button
                                key={index}
                                onClick={() => scrollMobileTo(index)}
                                className={`banner-pagination-dot${index === mobileCurrentIndex ? ' active' : ''}`}
                                aria-label={`Перейти к баннеру ${index + 1}`}
                            />
                        ))}
                    </div>
                )}
            </div>

            {/* Бегущая строка — на мобильных после баннеров, на десктопе перед лейаутом */}
            {marqueeData && (
                <div
                    className={`marquee-banner${marqueeData.link ? ' marquee-clickable' : ''}`}
                    onClick={() => marqueeData.link && navigate(marqueeData.link)}
                    role={marqueeData.link ? 'link' : undefined}
                    tabIndex={marqueeData.link ? 0 : undefined}
                    onKeyDown={(e) => {
                        if (marqueeData.link && (e.key === 'Enter' || e.key === ' ')) {
                            e.preventDefault();
                            navigate(marqueeData.link);
                        }
                    }}
                >
                    <div className="marquee-track">
                        <span className="marquee-text">{marqueeData.text}</span>
                        <span className="marquee-separator">✦</span>
                        <span className="marquee-text">{marqueeData.text}</span>
                        <span className="marquee-separator">✦</span>
                        <span className="marquee-text">{marqueeData.text}</span>
                        <span className="marquee-separator">✦</span>
                        <span className="marquee-text">{marqueeData.text}</span>
                        <span className="marquee-separator">✦</span>
                    </div>
                </div>
            )}

            {/* Десктопный двухколоночный лейаут */}
            <div className="banner-layout">

                {/* Левая колонка: 2 статичных баннера */}
                {staticBanners.length > 0 && (
                    <div className="banner-left-col">
                        {staticBanners.map((banner) => (
                            <div
                                key={banner.id}
                                className={`banner-static-item${banner.link_url ? ' banner-item-clickable' : ''}`}
                                onClick={() => handleBannerClick(banner)}
                                role={banner.link_url ? 'link' : undefined}
                                tabIndex={banner.link_url ? 0 : undefined}
                                onKeyDown={(e) => {
                                    if (banner.link_url && (e.key === 'Enter' || e.key === ' ')) {
                                        e.preventDefault();
                                        handleBannerClick(banner);
                                    }
                                }}
                            >
                                <div className="banner-image-wrapper">
                                    <img src={banner.image} alt={banner.name} className="banner-image" draggable={false} />
                                    <div className="banner-title">{banner.name}</div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {/* Правая колонка: слайдер */}
                {sliderBanners.length > 0 && (
                    <div className="banner-right-col">
                        <div className="banner-slider-viewport">
                            <div
                                className="banner-slider-track"
                                style={{
                                    transform: `translateX(calc(-${currentIndex * 100}% + ${dragOffset}px))`,
                                    transition: isDraggingRef.current ? 'none' : 'transform 0.4s ease',
                                }}
                                onMouseDown={handleMouseDown}
                                onMouseMove={handleMouseMove}
                                onMouseUp={handleDragEnd}
                                onTouchStart={handleTouchStart}
                                onTouchMove={handleTouchMove}
                                onTouchEnd={handleDragEnd}
                            >
                                {sliderBanners.map((banner) => (
                                    <div
                                        key={banner.id}
                                        className={`banner-slider-item${banner.link_url ? ' banner-item-clickable' : ''}`}
                                        onClick={() => handleBannerClick(banner)}
                                        role={banner.link_url ? 'link' : undefined}
                                        tabIndex={banner.link_url ? 0 : undefined}
                                        onKeyDown={(e) => {
                                            if (banner.link_url && (e.key === 'Enter' || e.key === ' ')) {
                                                e.preventDefault();
                                                handleBannerClick(banner);
                                            }
                                        }}
                                    >
                                        <div className="banner-image-wrapper">
                                            <img src={banner.image} alt={banner.name} className="banner-image" draggable={false} />
                                            <div className="banner-title">{banner.name}</div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* Кнопки навигации */}
                        {sliderBanners.length > 1 && (
                            <>
                                <button
                                    onClick={handlePrev}
                                    disabled={currentIndex === 0}
                                    className={`banner-nav-button banner-nav-prev${currentIndex === 0 ? ' disabled' : ''}`}
                                >
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
                                    </svg>
                                </button>
                                <button
                                    onClick={handleNext}
                                    disabled={currentIndex >= maxIndex}
                                    className={`banner-nav-button banner-nav-next${currentIndex >= maxIndex ? ' disabled' : ''}`}
                                >
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </>
                        )}

                        {/* Индикаторы пагинации (кружочки) */}
                        {sliderBanners.length > 1 && (
                            <div className="banner-pagination">
                                {sliderBanners.map((_, index) => (
                                    <button
                                        key={index}
                                        onClick={() => setCurrentIndex(index)}
                                        className={`banner-pagination-dot${index === currentIndex ? ' active' : ''}`}
                                        aria-label={`Перейти к баннеру ${index + 1}`}
                                    />
                                ))}
                            </div>
                        )}
                    </div>
                )}

            </div>
        </div>
    );
};

export default BannerSlider;

