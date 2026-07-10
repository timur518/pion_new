/**
 * TagPage - Страница тега товаров
 *
 * Содержит:
 * - Хлебные крошки
 * - Название тега
 * - Сортировка товаров
 * - Список товаров
 * - Блок "Собрать свой букет"
 */

import React, { useState, useMemo } from 'react';
import { useParams, Link, Navigate } from 'react-router-dom';
import { useProducts, useCity, useCart, useTags, useModals } from '@/hooks';
import { useStores, useStore } from '@/hooks/useStores';
import { Product } from '@/api/types';
import { Header, Footer, MobileHeader } from '@/components';
import { CategoriesSidebar, CartSidebar, ProductCard } from '@/components/blocks';
import { SEOHead } from '@/components/common';
import { SortLines, Close } from '@/components/icons';

type SortOption = 'price_asc' | 'price_desc' | null;

const TagPage: React.FC = () => {
    const { id } = useParams<{ id: string }>();
    const tagId = id ? parseInt(id, 10) : null;
    const { tags, loading: tagsLoading } = useTags();
    const { selectedCityId, selectedStoreId, isInitialized: cityInitialized } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });
    const effectiveStoreId = selectedStoreId || (stores.length > 0 ? stores[0].id : null);
    const { store: storeDetail } = useStore(effectiveStoreId);
    const splitEnabled = !!storeDetail?.payment_settings?.yandex_pay_enabled;
    const splitMinAmount = storeDetail?.payment_settings?.yandex_pay_min_amount != null
        ? Number(storeDetail.payment_settings.yandex_pay_min_amount)
        : 0;
    const { addItem } = useCart();
    const { openProductModal } = useModals();

    const [sortBy, setSortBy] = useState<SortOption>(null);
    const [sortDropdownOpen, setSortDropdownOpen] = useState(false);

    // Находим тег по id
    const tag = useMemo(() => {
        return tags.find(t => t.id === tagId);
    }, [tags, tagId]);

    // Загружаем товары для этого тега
    // Не делаем запрос пока tagId не определён, чтобы избежать загрузки всех товаров
    const { products: allProducts, loading: productsLoading } = useProducts(
        {
            city_id: selectedCityId || undefined,
            tag_id: tagId || undefined,
        },
        { enabled: !!tagId && cityInitialized }
    );

    // Сортируем товары
    const products = useMemo(() => {
        const sorted = [...allProducts];
        if (sortBy === 'price_asc') {
            sorted.sort((a, b) => {
                const priceA = parseFloat(a.sale_price || a.price);
                const priceB = parseFloat(b.sale_price || b.price);
                return priceA - priceB;
            });
        } else if (sortBy === 'price_desc') {
            sorted.sort((a, b) => {
                const priceA = parseFloat(a.sale_price || a.price);
                const priceB = parseFloat(b.sale_price || b.price);
                return priceB - priceA;
            });
        }
        return sorted;
    }, [allProducts, sortBy]);

    const handleProductClick = (product: Product) => {
        openProductModal(product);
    };

    const handleAddToCart = (product: Product) => {
        addItem({
            id: product.id,
            name: product.name,
            price: product.sale_price || product.price,
            ...(product.sale_price ? { original_price: product.price } : {}),
            quantity: 1,
            image: product.image,
        });
    };

    const handleSortChange = (option: SortOption) => {
        setSortBy(option);
        setSortDropdownOpen(false);
    };

    const handleSortReset = () => {
        setSortBy(null);
        setSortDropdownOpen(false);
    };

    const handleSortClose = (e: React.MouseEvent) => {
        e.stopPropagation();
        setSortBy(null);
    };

    // Если теги загружены, но тег не найден - редирект на 404
    if (!tagsLoading && !tag && tagId) {
        return <Navigate to="/404" replace />;
    }

    const loading = tagsLoading || productsLoading;

    return (
        <div className="app-container">
            {/* SEO метатеги */}
            <SEOHead title={tag?.name ? `${tag.name} - Доставка цветов` : undefined} />

            {/* Mobile Header */}
            <MobileHeader />

            <Header />

            <main className="main-content">
                <div className="body-container mt-5">
                    <div className="flex gap-6">
                        {/* Левая колонка - Категории */}
                        <CategoriesSidebar />

                        {/* Центральная колонка - Основной контент */}
                        <div className="flex-1 min-w-0 space-y-6">
                            {/* Блок основного контента */}
                            <div className="block-container">
                                {/* Хлебные крошки */}
                                <nav className="breadcrumbs">
                                    <Link to="/" className="breadcrumb-link">
                                        ❮  Назад на Главную
                                    </Link>
                                </nav>

                                {/* Заголовок тега */}
                                <h1 className="category-title">{tag?.name || 'Тег'}</h1>

                                {/* Разделительная линия */}
                                <div className="category-divider" />

                                {/* Панель сортировки */}
                                <div className="category-toolbar">
                                    <p className="products-count">
                                        Товаров: {loading ? '...' : products.length} шт
                                    </p>

                                    {/* Кнопка сортировки */}
                                    <div style={{ position: 'relative' }}>
                                        <button
                                            className={`sort-button ${sortBy ? 'active' : ''} ${sortDropdownOpen ? 'open' : ''}`}
                                            onClick={() => setSortDropdownOpen(!sortDropdownOpen)}
                                        >
                                            {!sortBy && (
                                                <span className="sort-button-icon">
                                                    <SortLines className="w-4 h-4" />
                                                </span>
                                            )}
                                            <span className="sort-button-text">
                                                {sortBy === 'price_asc' && 'Сначала дешевле'}
                                                {sortBy === 'price_desc' && 'Сначала дороже'}
                                                {!sortBy && 'Сортировать'}
                                            </span>
                                            {sortBy && (
                                                <span className="sort-button-close" onClick={handleSortClose}>
                                                    <Close className="w-[9px] h-[9px]" />
                                                </span>
                                            )}
                                        </button>

                                        {/* Выпадающее меню */}
                                        {sortDropdownOpen && (
                                            <div className="sort-dropdown">
                                                <div
                                                    className="sort-option"
                                                    onClick={() => handleSortChange('price_asc')}
                                                >
                                                    Сначала дешевле
                                                </div>
                                                <div
                                                    className="sort-option"
                                                    onClick={() => handleSortChange('price_desc')}
                                                >
                                                    Сначала дороже
                                                </div>
                                                <div
                                                    className="sort-option-reset"
                                                    onClick={handleSortReset}
                                                >
                                                    Сбросить
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                </div>

                                {/* Сетка товаров */}
                                {loading ? (
                                    <div className="products-grid">
                                        {[1, 2, 3, 4, 5, 6].map((i) => (
                                            <div key={i} className="product-skeleton">
                                                <div className="product-skeleton-image"></div>
                                                <div className="product-skeleton-content">
                                                    <div className="product-skeleton-title"></div>
                                                    <div className="product-skeleton-price"></div>
                                                    <div className="product-skeleton-button"></div>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                ) : products.length === 0 ? (
                                    <div className="text-center py-12">
                                        <p className="text-gray-500">
                                            Нет товаров с этим тегом
                                        </p>
                                    </div>
                                ) : (
                                    <div className="products-grid">
                                        {products.map((product) => (
                                            <React.Fragment key={product.id}>
                                                <ProductCard
                                                    product={product}
                                                    onClick={handleProductClick}
                                                    onAddToCart={handleAddToCart}
                                                    splitEnabled={splitEnabled}
                                                    splitMinAmount={splitMinAmount}
                                                />
                                            </React.Fragment>
                                        ))}
                                    </div>
                                )}
                            </div>

                            {/* Блок "Собрать свой букет"
                            <BouquetBuilder /> */}

                            {/* Footer */}
                            <Footer />
                        </div>

                        {/* Правая колонка - Корзина */}
                        <CartSidebar />
                    </div>
                </div>
            </main>
        </div>
    );
};

export default TagPage;
