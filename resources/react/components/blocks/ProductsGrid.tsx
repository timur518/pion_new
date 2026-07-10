/**
 * ProductsGrid - Универсальная сетка товаров
 * Отображает товары с различными фильтрами и настройками
 * Использует ProductCard для отображения каждого товара
 */

import React from 'react';
import { Link } from 'react-router-dom';
import { useProducts, useCart, useCity } from '@/hooks';
import { useStores, useStore } from '@/hooks/useStores';
import { Product, ProductParams } from '@/api/types';
import ProductCard from './ProductCard';
import PromoBlock from './PromoBlock';

interface ProductsGridProps {
    /** Заголовок блока */
    title?: string;
    /** ID категории для фильтрации */
    category_id?: number;
    /** ID категорий для исключения из выборки (число или массив) */
    exclude_category_id?: number | number[];
    /** Slug категории для формирования ссылки "Смотреть все" */
    category_slug?: string;
    /** Показывать только товары со скидкой */
    on_sale?: boolean;
    /** Случайный порядок товаров */
    random?: boolean;
    /** Количество товаров */
    limit?: number;
    /** Показывать кнопку "Смотреть все" */
    showViewAll?: boolean;
    /** Минимальная цена */
    price_min?: number;
    /** Максимальная цена */
    price_max?: number;
    /** Вставлять промоблок через каждые N товаров (0 или false = не показывать) */
    promoblock?: boolean | number;
    /** Обработчик клика по товару */
    onProductClick?: (product: Product) => void;
}

const ProductsGrid: React.FC<ProductsGridProps> = ({
    title = 'Наши товары',
    category_id,
    exclude_category_id,
    category_slug,
    on_sale,
    random,
    limit = 8,
    showViewAll = false,
    price_min,
    price_max,
    promoblock = false,
    onProductClick
}) => {
    const { selectedCityId, selectedStoreId, isInitialized: cityInitialized } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });
    const effectiveStoreId = selectedStoreId || (stores.length > 0 ? stores[0].id : null);
    const { store: storeDetail } = useStore(effectiveStoreId);
    const splitEnabled = !!storeDetail?.payment_settings?.yandex_pay_enabled;
    const splitMinAmount = storeDetail?.payment_settings?.yandex_pay_min_amount != null
        ? Number(storeDetail.payment_settings.yandex_pay_min_amount)
        : 0;

    // Формируем параметры запроса
    // exclude_category_id может быть числом или массивом — преобразуем в строку через запятую
    const excludeCategoryParam = Array.isArray(exclude_category_id)
        ? exclude_category_id.join(',')
        : exclude_category_id;

    const params: ProductParams = {
        city_id: selectedCityId || undefined,
        category_id,
        exclude_category_id: excludeCategoryParam as any,
        on_sale,
        random,
        limit,
        price_min,
        price_max,
    };

    // Загружаем товары с заданными параметрами
    const { products, loading } = useProducts(params, { enabled: cityInitialized });
    const { addItem } = useCart();

    // Формируем URL для кнопки "Смотреть все"
    const viewAllUrl = category_slug ? `/category/${category_slug}` : undefined;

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

    if (loading) {
        return (
            <section className="block-container">
                <div className="products-grid-header">
                    <h2 className="products-grid-title-inline">{title}</h2>
                    {showViewAll && viewAllUrl && (
                        <Link
                            to={viewAllUrl}
                            className="view-all-button"
                        >
                            Показать все
                        </Link>
                    )}
                </div>
                <div className="products-grid">
                    {Array.from({ length: limit }, (_, i) => i + 1).map((i) => (
                        <div key={i} className="product-skeleton">
                            <div className="product-skeleton-image"></div>
                            <div className="product-skeleton-info">
                                <div className="product-skeleton-name"></div>
                                <div className="product-skeleton-name-short"></div>
                                <div className="product-skeleton-prices">
                                    <div className="product-skeleton-price-old"></div>
                                    <div className="product-skeleton-price-sale"></div>
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            </section>
        );
    }

    return (
        <section className="block-container">
            <div className="products-grid-header">
                <h2 className="products-grid-title-inline">{title}</h2>
                {showViewAll && viewAllUrl && products.length > 0 && (
                    <Link
                        to={viewAllUrl}
                        className="view-all-button"
                    >
                        Показать все
                    </Link>
                )}
            </div>

            {products.length === 0 ? (
                <div className="products-grid-empty">
                    <p className="products-grid-empty-text">Нет доступных товаров</p>
                </div>
            ) : (
                <div className="products-grid">
                    {(() => {
                        const interval = typeof promoblock === 'number' ? promoblock : (promoblock ? products.length : 0);
                        const elements: React.ReactNode[] = [];

                        products.forEach((product, index) => {
                            elements.push(
                                <React.Fragment key={product.id}>
                                    <ProductCard
                                        product={product}
                                        onClick={onProductClick}
                                        onAddToCart={handleAddToCart}
                                        splitEnabled={splitEnabled}
                                        splitMinAmount={splitMinAmount}
                                    />
                                </React.Fragment>
                            );

                            // Вставляем промоблок после каждых N товаров
                            if (interval > 0 && (index + 1) % interval === 0 && index < products.length - 1) {
                                elements.push(
                                    <React.Fragment key={`promo-${index}`}>
                                        <PromoBlock />
                                    </React.Fragment>
                                );
                            }
                        });

                        // Если promoblock=true (boolean) — добавляем один промоблок в конце
                        if (promoblock === true) {
                            elements.push(
                                <React.Fragment key="promo-end">
                                    <PromoBlock />
                                </React.Fragment>
                            );
                        }

                        return elements;
                    })()}
                </div>
            )}
        </section>
    );
};

export default ProductsGrid;
