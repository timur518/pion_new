/**
 * HomePage - Главная страница приложения
 */

import React from 'react';
import { Header, Footer, MobileHeader } from '@/components';
import {
    CategoriesSidebar,
    CartSidebar,
    BouquetBuilder,
    ProductsGrid,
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

                            {/* До 2500 руб */}
                            <ProductsGrid
                                title="До 2 500 ₽"
                                price_max={2500}
                                exclude_category_id={15}
                                limit={8}
                                showViewAll={false}
                                onProductClick={handleProductClick}
                            />

                            {/* До 3500 руб */}
                            <ProductsGrid
                                title="До 3 500 ₽"
                                price_max={3500}
                                exclude_category_id={15}
                                limit={8}
                                showViewAll={false}
                                onProductClick={handleProductClick}
                            />

                            {/* До 5000 руб */}
                            <ProductsGrid
                                title="До 5 000 ₽"
                                price_max={5000}
                                exclude_category_id={15}
                                limit={8}
                                showViewAll={false}
                                onProductClick={handleProductClick}
                            />

                            {/* От 5000 руб */}
                            <ProductsGrid
                                title="От 5 000 ₽"
                                price_min={5000}
                                exclude_category_id={15}
                                limit={12}
                                showViewAll={false}
                                promoblock={true}
                                onProductClick={handleProductClick}
                            />

                            {/* WOW (category_id = 9) */}
                            <ProductsGrid
                                title="WOW-букеты"
                                category_id={9}
                                exclude_category_id={15}
                                limit={12}
                                showViewAll={false}
                                promoblock={true}
                                onProductClick={handleProductClick}
                            />

                            {/* Акции (товары со скидкой) */}
                            <ProductsGrid
                                title="Акции"
                                on_sale={true}
                                exclude_category_id={15}
                                limit={8}
                                showViewAll={false}
                                onProductClick={handleProductClick}
                            />

                            {/* Цветы в вазах (category_id = 13) */}
                            <ProductsGrid
                                title="Цветы в вазах"
                                category_id={13}
                                exclude_category_id={15}
                                limit={8}
                                showViewAll={false}
                                onProductClick={handleProductClick}
                            />

                            {/* Собрать букет
                            <BouquetBuilder /> */}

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
