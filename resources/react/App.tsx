/**
 * App - Главный компонент приложения
 */

import React from 'react';
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider, CartProvider, CityProvider, SettingsProvider, CitiesProvider, ModalsProvider } from '@/contexts';
import { AppLoader } from '@/components';
import { ScrollToTop } from '@/components/common';
import { useUtmTracking } from '@/hooks';
import HomePage from '@/pages/HomePage';
import CategoryPage from '@/pages/CategoryPage';
import TagPage from '@/pages/TagPage';
import ProductPage from '@/pages/ProductPage';
import BlogPage from '@/pages/BlogPage';
import ArticlePage from '@/pages/ArticlePage';
import YandexCallbackPage from '@/pages/YandexCallbackPage';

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

                                            {/* Яндекс OAuth callback */}
                                            <Route path="/auth/yandex/callback" element={<YandexCallbackPage />} />

                                            {/* Блог */}
                                            <Route path="/blog" element={<BlogPage />} />
                                            <Route path="/blog/:slug" element={<ArticlePage />} />

                                            {/* Страница товара */}
                                            <Route path="/:categorySlug/:productId" element={<ProductPage />} />

                                            {/* Редирект на главную для неизвестных маршрутов */}
                                            <Route path="*" element={<Navigate to="/" replace />} />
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
