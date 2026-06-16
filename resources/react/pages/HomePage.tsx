/**
 * HomePage - Главная страница приложения
 */

import React from 'react';
import { Header, Footer, MobileHeader } from '@/components';
import {
    CategoriesSidebar,
    CartSidebar,
    ProductsGrid,
    ArticlesGrid,
} from '@/components/blocks';
import BannerSlider from '@/components/blocks/BannerSlider';
import { SEOHead } from '@/components/common';
import { useModals } from '@/hooks';
import { Product } from '@/api/types';

const HomePage: React.FC = () => {
    const { openProductModal } = useModals();

    const handleProductClick = (product: Product) => {
        openProductModal(product);
    };

    return (
        <div className="app-container">
            {/* SEO метатеги */}
            <SEOHead />

            {/* Mobile Header */}
            <MobileHeader />

            {/* Header */}
            <Header />

            {/* Основной контент */}
            <main className="main-content">
                <div className="body-container mt-5">
                    <div className="flex gap-6">
                        {/* Левая колонка - Категории */}
                        <CategoriesSidebar />

                        {/* Центральная колонка - Основной контент */}
                        <div className="flex-1 min-w-0 space-y-6">
                            {/* Баннеры */}
                            <BannerSlider />

                            {/*
                              Основная секция товаров.
                              Доступные опции ProductsGrid:
                              - title (string)              — заголовок секции
                              - category_id (number)        — фильтр по ID категории
                              - exclude_category_id (number|number[]) — исключить товары из категории(й)
                              - category_slug (string)      — slug для ссылки «Смотреть все»
                              - on_sale (boolean)           — только товары со скидкой
                              - random (boolean)            — случайный порядок
                              - limit (number)              — максимальное кол-во товаров
                              - showViewAll (boolean)       — кнопка «Показать все»
                              - price_min (number)          — минимальная цена
                              - price_max (number)          — максимальная цена
                              - promoblock (boolean|number) — true = один промоблок в конце,
                                                              number = промоблок через каждые N товаров
                              - onProductClick (function)   — обработчик клика по товару
                            */}
                            <ProductsGrid
                                title="Наши букеты"
                                price_min={2000}
                                exclude_category_id={[12, 15]}
                                limit={100}
                                showViewAll={false}
                                promoblock={15}
                                onProductClick={handleProductClick}
                            />

                            {/* Блок статей из блога */}
                            <ArticlesGrid
                                title="Блог PIONFLO"
                                limit={8}
                                showViewAll
                            />

                            {/* Footer внутри центральной колонки */}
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

export default HomePage;
