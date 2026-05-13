/**
 * MobileHeader - Мобильная шапка сайта
 *
 * Содержит:
 * - Кнопка выбора города (слева)
 * - Расширяемая поисковая строка (справа)
 */

import React, { useState, useRef, useEffect, useMemo } from 'react';
import { useNavigate } from 'react-router-dom';
import { useCities } from '@/contexts';
import { useCity, useStores, useModals } from '@/hooks';
import { productService } from '@/api/services';
import { SearchSuggestions } from '@/components/common';
import type { SearchSuggestion } from '@/components/common/SearchSuggestions';
import markerIcon from '/public/images/icons/marker.svg';

const MobileHeader: React.FC = () => {
    const navigate = useNavigate();
    const { cities, loading: citiesLoading } = useCities();
    const { selectedCityId, selectedStoreId, isInitialized: cityInitialized } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });
    const { openDeliveryPickupModal } = useModals();

    // Search state
    const [isSearchOpen, setIsSearchOpen] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const [searchSuggestions, setSearchSuggestions] = useState<SearchSuggestion[]>([]);
    const [showSuggestions, setShowSuggestions] = useState(false);
    const [selectedSuggestionIndex, setSelectedSuggestionIndex] = useState(-1);
    const [isSearching, setIsSearching] = useState(false);
    const [isWaitingForSearch, setIsWaitingForSearch] = useState(false);

    const searchContainerRef = useRef<HTMLDivElement>(null);
    const searchInputRef = useRef<HTMLInputElement>(null);
    const searchTimeoutRef = useRef<NodeJS.Timeout | null>(null);

    // Закрытие поиска при клике вне
    useEffect(() => {
        const handleClickOutside = (event: MouseEvent) => {
            if (searchContainerRef.current && !searchContainerRef.current.contains(event.target as Node)) {
                setShowSuggestions(false);
                // Закрываем поиск если кликнули вне и поле пустое
                if (!searchQuery.trim()) {
                    setIsSearchOpen(false);
                }
            }
        };

        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, [searchQuery]);

    // Фокус на инпуте при открытии поиска
    useEffect(() => {
        if (isSearchOpen && searchInputRef.current) {
            searchInputRef.current.focus();
        }
    }, [isSearchOpen]);

    // Поиск товаров с debounce
    useEffect(() => {
        // Очищаем предыдущий таймер
        if (searchTimeoutRef.current) {
            clearTimeout(searchTimeoutRef.current);
        }

        // Если запрос пустой, очищаем подсказки
        if (!searchQuery.trim()) {
            setSearchSuggestions([]);
            setShowSuggestions(false);
            setIsSearching(false);
            setIsWaitingForSearch(false);
            return;
        }

        // Показываем индикатор ожидания сразу
        setIsWaitingForSearch(true);
        setShowSuggestions(true);

        // Запускаем поиск с задержкой 2 секунды после остановки ввода
        searchTimeoutRef.current = setTimeout(async () => {
            setIsSearching(true);
            setIsWaitingForSearch(false);

            try {
                const products = await productService.getProducts({
                    search: searchQuery,
                    city_id: selectedCityId || undefined,
                });

                // Ограничиваем количество подсказок до 20
                const suggestions: SearchSuggestion[] = products.slice(0, 20).map(product => ({
                    id: product.id,
                    name: product.name,
                    price: product.price,
                    sale_price: product.sale_price,
                    image: product.image,
                }));

                setSearchSuggestions(suggestions);
                setShowSuggestions(true);
            } catch (error) {
                console.error('Search error:', error);
                setSearchSuggestions([]);
                setShowSuggestions(true);
            } finally {
                setIsSearching(false);
            }
        }, 2000);

        return () => {
            if (searchTimeoutRef.current) {
                clearTimeout(searchTimeoutRef.current);
            }
        };
    }, [searchQuery, selectedCityId]);

    const currentCity = cities.find(city => city.id === selectedCityId);
    const currentStore = stores.find(s => s.id === selectedStoreId) ?? (stores.length > 0 ? stores[0] : null);

    // Бегущая строка из магазина текущего города
    const marqueeText = useMemo(() => {
        const activeStore = stores.find(s => s.marquee_active && s.marquee_text);
        return activeStore?.marquee_text || null;
    }, [stores]);

    const getCityDisplayText = () => {
        if (citiesLoading || !cityInitialized) {
            return 'Загрузка...';
        }
        return currentCity?.name || 'Выберите город';
    };

    const handleSearchButtonClick = () => {
        if (!isSearchOpen) {
            setIsSearchOpen(true);
        }
    };

    const closeSearch = () => {
        setIsSearchOpen(false);
        setSearchQuery('');
        setSearchSuggestions([]);
        setShowSuggestions(false);
        setSelectedSuggestionIndex(-1);
    };

    const handleSuggestionClick = (suggestion: SearchSuggestion) => {
        navigate(`/product/${suggestion.id}`);
        closeSearch();
    };

    const handleSearchInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        setSearchQuery(e.target.value);
        setSelectedSuggestionIndex(-1);
    };

    const handleSearchKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'Escape') {
            closeSearch();
            return;
        }

        if (e.key === 'Enter') {
            e.preventDefault();
            if (selectedSuggestionIndex >= 0 && selectedSuggestionIndex < searchSuggestions.length) {
                handleSuggestionClick(searchSuggestions[selectedSuggestionIndex]);
            }
            return;
        }

        if (!showSuggestions || searchSuggestions.length === 0) return;

        switch (e.key) {
            case 'ArrowDown':
                e.preventDefault();
                setSelectedSuggestionIndex(prev =>
                    prev < searchSuggestions.length - 1 ? prev + 1 : prev
                );
                break;
            case 'ArrowUp':
                e.preventDefault();
                setSelectedSuggestionIndex(prev => prev > 0 ? prev - 1 : -1);
                break;
        }
    };

    return (
        <header className="mobile-header">
            <div className="mobile-header-content">
                {/* Кнопка выбора города — открывает попап */}
                <div className={`mobile-city-wrapper ${isSearchOpen ? 'hidden' : ''}`}>
                    <button
                        onClick={() => openDeliveryPickupModal()}
                        className="mobile-city-button"
                    >
                        <img src={markerIcon} alt="Город" className="mobile-city-icon" />
                        <span className="mobile-city-text">
                            <span className="mobile-city-name">{getCityDisplayText()}</span>
                            {currentStore?.address && (
                                <span className="mobile-city-address">{currentStore.address}</span>
                            )}
                        </span>
                    </button>
                </div>

                {/* Обёртка для поиска и подсказок */}
                <div className="mobile-search-wrapper" ref={searchContainerRef}>
                    {/* Поисковая строка */}
                    <div className={`mobile-search-container ${isSearchOpen ? 'expanded' : ''}`}>
                        {/* Кнопка закрытия поиска */}
                        {isSearchOpen && (
                            <button
                                onClick={closeSearch}
                                className="mobile-search-close"
                                type="button"
                            >
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>
                        )}

                        {/* Поле ввода */}
                        <input
                            ref={searchInputRef}
                            type="text"
                            value={searchQuery}
                            onChange={handleSearchInputChange}
                            onKeyDown={handleSearchKeyDown}
                            placeholder="Поиск по цветам"
                            className="mobile-search-input"
                            autoComplete="off"
                        />

                        {/* Кнопка поиска */}
                        <button
                            onClick={handleSearchButtonClick}
                            className="mobile-search-button"
                            type="button"
                        >
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" className="mobile-search-icon">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </button>
                    </div>

                    {/* Поисковые подсказки - ВЫНЕСЕНЫ из контейнера поиска */}
                    {isSearchOpen && showSuggestions && (
                        <SearchSuggestions
                            suggestions={searchSuggestions}
                            onSuggestionClick={handleSuggestionClick}
                            selectedIndex={selectedSuggestionIndex}
                            searchQuery={searchQuery}
                            isLoading={isWaitingForSearch || isSearching}
                        />
                    )}
                </div>
            </div>

            {/* Бегущая строка (мобильная версия) */}
            {marqueeText && (
                <div className="marquee-banner mobile-marquee">
                    <div className="marquee-track">
                        <span className="marquee-text">{marqueeText}</span>
                        <span className="marquee-separator">✦</span>
                        <span className="marquee-text">{marqueeText}</span>
                        <span className="marquee-separator">✦</span>
                        <span className="marquee-text">{marqueeText}</span>
                        <span className="marquee-separator">✦</span>
                        <span className="marquee-text">{marqueeText}</span>
                        <span className="marquee-separator">✦</span>
                    </div>
                </div>
            )}
        </header>
    );
};

export default MobileHeader;

