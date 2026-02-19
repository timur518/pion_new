/**
 * App - Главный компонент приложения
 */

import React from 'react';
import { BrowserRouter, Routes, Route } from 'react-router-dom';
import { AuthProvider, CartProvider, CityProvider, SettingsProvider, CitiesProvider, ModalsProvider } from '@/contexts';
import { AppLoader } from '@/components';
import { ScrollToTop } from '@/components/common';
import { useUtmTracking } from '@/hooks';
import HomePage from '@/pages/HomePage';
import CategoryPage from '@/pages/CategoryPage';
import TagPage from '@/pages/TagPage';
import ProductPage from '@/pages/ProductPage';
import NotFoundPage from '@/pages/NotFoundPage';

function App() {
    // Автоматическое отслеживание UTM-меток при загрузке страницы
    useUtmTracking();

    return (
        <BrowserRouter>
            <ScrollToTop />
            <SettingsProvider>
                <AuthProvider>
                    <CitiesProvider>
                        <CityProvider>
                            <CartProvider>
                                <ModalsProvider>
                                    <AppLoader>
                                        <Routes>
                                            {/* Главная страница */}
                                            <Route path="/" element={<HomePage />} />

                                            {/* Страница категории */}
                                            <Route path="/category/:slug" element={<CategoryPage />} />

                                            {/* Страница тега */}
                                            <Route path="/tag/:id" element={<TagPage />} />

                                            {/* Страница товара */}
                                            <Route path="/:categorySlug/:productId" element={<ProductPage />} />

                                            {/* 404 */}
                                            <Route path="*" element={<NotFoundPage />} />
                                        </Routes>
                                    </AppLoader>
                                </ModalsProvider>
                            </CartProvider>
                        </CityProvider>
                    </CitiesProvider>
                </AuthProvider>
            </SettingsProvider>
        </BrowserRouter>
    );
}

export default App;
