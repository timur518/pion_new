/**
 * CategoryPage - Страница категории товаров
 *
 * Содержит:
 * - Хлебные крошки
 * - Название категории
 * - Фильтры по тегам
 * - Сортировка товаров
 * - Список товаров
 * - Блок "Ищу подарок" (карусель тегов)
 * - Блок "Собрать свой букет"
 */

import React, { useState, useMemo, useRef, useEffect } from 'react';
import { useParams, Link, Navigate } from 'react-router-dom';
import { useCategories, useProducts, useCity, useCart, useTags, useModals } from '@/hooks';
import { useStores, useStore } from '@/hooks/useStores';
import { Product, ProductTag } from '@/api/types';
import { Header, Footer, MobileHeader } from '@/components';
import { CategoriesSidebar, CartSidebar, ProductCard } from '@/components/blocks';
import { SEOHead } from '@/components/common';
import { SortLines, Close } from '@/components/icons';

type SortOption = 'price_asc' | 'price_desc' | null;

const CategoryPage: React.FC = () => {
    const { slug } = useParams<{ slug: string }>();
    const { categories, loading: categoriesLoading } = useCategories();
    const { selectedCityId, selectedStoreId, isInitialized: cityInitialized } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });
    const effectiveStoreId = selectedStoreId || (stores.length > 0 ? stores[0].id : null);
    const { store: storeDetail } = useStore(effectiveStoreId);
    const splitEnabled = !!storeDetail?.payment_settings?.yandex_pay_enabled;
    const splitMinAmount = storeDetail?.payment_settings?.yandex_pay_min_amount != null
        ? Number(storeDetail.payment_settings.yandex_pay_min_amount)
        : 0;
    const { addItem } = useCart();
    const { tags: allTags } = useTags();
    const { openProductModal } = useModals();

    const [selectedTags, setSelectedTags] = useState<number[]>([]);
    const [sortBy, setSortBy] = useState<SortOption>(null);
    const [sortDropdownOpen, setSortDropdownOpen] = useState(false);
    const [carouselOffset, setCarouselOffset] = useState(0);
    const [maxScroll, setMaxScroll] = useState(0);
    const carouselRef = useRef<HTMLDivElement>(null);

    // Находим категорию по slug
    const category = useMemo(() => {
        return categories.find(c => c.slug === slug);
    }, [categories, slug]);

    // Сбрасываем выбранные теги и сортировку при смене категории
    useEffect(() => {
        setSelectedTags([]);
        // Категория "Акции" (id: 3) — сортировка от дешёвых к дорогим по умолчанию
        setSortBy(category?.id === 3 ? 'price_asc' : null);
    }, [slug, category?.id]);

    // Загружаем товары для этой категории
    // Не делаем запрос пока категория не определена, чтобы избежать загрузки всех товаров
    const { products: allProducts, loading: productsLoading } = useProducts(
        {
            city_id: selectedCityId || undefined,
            category_id: category?.id,
        },
        { enabled: !!category?.id && cityInitialized }
    );

    // Получаем уникальные теги из товаров категории
    const categoryTags = useMemo(() => {
        const tagsMap = new Map<number, ProductTag>();
        allProducts.forEach(product => {
            product.tags.forEach(tag => {
                if (!tagsMap.has(tag.id)) {
                    tagsMap.set(tag.id, tag);
                }
            });
        });
        return Array.from(tagsMap.values());
    }, [allProducts]);

    // Фильтруем теги для карусели "Ищу подарок" - только теги с отметкой "Это повод"
    const occasionTags = useMemo(() => {
        return allTags.filter(tag => tag.is_occasion);
    }, [allTags]);

    // Фильтруем товары по выбранным тегам
    const filteredProducts = useMemo(() => {
        if (selectedTags.length === 0) {
            return allProducts;
        }
        return allProducts.filter(product =>
            selectedTags.every(tagId =>
                product.tags.some(tag => tag.id === tagId)
            )
        );
    }, [allProducts, selectedTags]);

    // Сортируем товары
    const products = useMemo(() => {
        const sorted = [...filteredProducts];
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
        // Если sortBy === null, возвращаем без сортировки
        return sorted;
    }, [filteredProducts, sortBy]);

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

    const handleTagToggle = (tagId: number) => {
        setSelectedTags(prev =>
            prev.includes(tagId)
                ? [] // Если тег уже выбран - снимаем его
                : [tagId] // Иначе выбираем только этот тег (заменяем предыдущий)
        );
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

    // Обновляем максимальную прокрутку при изменении размеров
    useEffect(() => {
        const updateMaxScroll = () => {
            if (carouselRef.current) {
                const container = carouselRef.current;
                const track = container.querySelector('.tags-carousel-track') as HTMLElement;
                if (track) {
                    const max = Math.max(0, track.scrollWidth - container.offsetWidth);
                    setMaxScroll(max);
                }
            }
        };

        updateMaxScroll();
        window.addEventListener('resize', updateMaxScroll);
        return () => window.removeEventListener('resize', updateMaxScroll);
    }, [occasionTags]);

    const handleCarouselScroll = (direction: 'left' | 'right') => {
        if (!carouselRef.current) return;

        const scrollAmount = carouselRef.current.offsetWidth;

        const newOffset = direction === 'left'
            ? Math.max(0, carouselOffset - scrollAmount)
            : Math.min(maxScroll, carouselOffset + scrollAmount);
        setCarouselOffset(newOffset);
    };

    // Проверяем, можно ли прокручивать карусель
    const canScrollLeft = carouselOffset > 0;
    const canScrollRight = carouselOffset < maxScroll;

    // Если категории загружены, но категория не найдена - редирект на 404
    if (!categoriesLoading && !category) {
        return <Navigate to="/404" replace />;
    }

    const loading = categoriesLoading || productsLoading;
    const shortDescription = category?.short_description?.trim();
    const description = shortDescription && <p className="category-description">{shortDescription}</p>;

    return (
        <div className="app-container">
            {/* SEO метатеги */}
            <SEOHead title={category?.name ? `${category.name} - Доставка цветов` : undefined} />

            {/* Mobile Header */}
            <MobileHeader />

            <Header />

            <main className="main-content">
                <div className="body-container mt-5">
                    <div className="flex gap-6">
                        {/* Левая колонка - Категории */}
                        <CategoriesSidebar selectedCategoryId={category?.id} />

                        {/* Центральная колонка - Основной контент */}
                        <div className="flex-1 min-w-0 space-y-6">
                            {/* Опциональная обложка категории */}
                            {category?.image && (
                                <div
                                    className="category-cover"
                                    style={{ backgroundImage: `url(${category.image})` }}
                                >
                                    <Link to="/" className="category-cover-breadcrumb">
                                        ❮ Назад на Главную
                                    </Link>
                                    <div className="category-cover-heading">
                                        <h1 className="category-cover-title">{category.name}</h1>
                                        {description}
                                    </div>
                                </div>
                            )}

                            {/* Блок основного контента */}
                            <div className="block-container">
                                {/* Хлебные крошки (только если нет обложки) */}
                                {!category?.image && (
                                    <>
                                        <nav className="breadcrumbs">
                                            <Link to="/" className="breadcrumb-link">
                                                ❮  Назад на Главную
                                            </Link>
                                        </nav>

                                        {/* Заголовок категории */}
                                        <h1 className="category-title">{category?.name || 'Категория'}</h1>
                                        {description}
                                    </>
                                )}

                                {/* Фильтры по тегам */}
                                {categoryTags.length > 0 && (
                                    <div className="category-filters">
                                        <div className="tags-container">
                                            {categoryTags.map(tag => {
                                                const isActive = selectedTags.includes(tag.id);
                                                return (
                                                    <button
                                                        key={tag.id}
                                                        className={`tag-filter ${isActive ? 'active' : 'inactive'}`}
                                                        onClick={() => handleTagToggle(tag.id)}
                                                    >
                                                        <span>{tag.name}</span>
                                                        {isActive && (
                                                            <span className="tag-filter-close">
                                                                <Close className="w-[9px] h-[9px]" />
                                                            </span>
                                                        )}
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    </div>
                                )}

                                {/* Разделительная линия (скрыта если есть обложка и нет тегов) */}
                                {!(category?.image && categoryTags.length === 0) && (
                                    <div className="category-divider" />
                                )}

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
                                            {selectedTags.length > 0
                                                ? 'Нет товаров с выбранными тегами'
                                                : 'В этой категории пока нет товаров'}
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

                            {/* Блок "Поводы" */}
                            {occasionTags.length > 0 && (
                                <div className="block-container gift-finder">
                                    <h2 className="gift-finder-title">Выберите по поводу</h2>

                                    <div className="tags-carousel">
                                        {/* Стрелка влево */}
                                        <button
                                            className={`carousel-arrow carousel-arrow-left ${!canScrollLeft ? 'disabled' : ''}`}
                                            onClick={() => handleCarouselScroll('left')}
                                            disabled={!canScrollLeft}
                                        >
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
                                            </svg>
                                        </button>

                                        {/* Контейнер карусели */}
                                        <div className="tags-carousel-container" ref={carouselRef}>
                                            <div
                                                className="tags-carousel-track"
                                                style={{ transform: `translateX(-${carouselOffset}px)` }}
                                            >
                                                {occasionTags.map(tag => (
                                                    <Link key={tag.id} to={`/tag/${tag.id}`} className="tag-circle-item">
                                                        <div
                                                            className="tag-circle"
                                                            style={tag.image
                                                                ? { backgroundImage: `url(${tag.image})`, backgroundSize: 'cover', backgroundPosition: 'center' }
                                                                : { backgroundColor: tag.color }
                                                            }
                                                        />
                                                        <span className="tag-circle-name">{tag.name}</span>
                                                    </Link>
                                                ))}
                                            </div>
                                        </div>

                                        {/* Стрелка вправо */}
                                        <button
                                            className={`carousel-arrow carousel-arrow-right ${!canScrollRight ? 'disabled' : ''}`}
                                            onClick={() => handleCarouselScroll('right')}
                                            disabled={!canScrollRight}
                                        >
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            )}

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

export default CategoryPage;
