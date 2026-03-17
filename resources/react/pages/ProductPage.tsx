/**
 * ProductPage - Страница товара
 * Открывает главную страницу с модальным окном товара
 * URL: /:categorySlug/:productId
 */

import React, { useEffect, useRef } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import HomePage from './HomePage';
import { useProductDetail, useModals, useCity } from '@/hooks';
import { ProductSchema } from '@/components/common';

const ProductPage: React.FC = () => {
    const { productId } = useParams<{ categorySlug: string; productId: string }>();
    const navigate = useNavigate();
    const { openProductModal } = useModals();
    const { needsCitySelection, setSelectedCityId, dismissCitySelection } = useCity();
    const hasOpenedModal = useRef(false);
    const hasSwitchedCity = useRef(false);

    const { product, loading } = useProductDetail(productId ? parseInt(productId, 10) : null);

    // Если первый визит (needsCitySelection) и товар загружен — сменить город на город товара
    useEffect(() => {
        if (product && !loading && needsCitySelection && !hasSwitchedCity.current) {
            if (product.cities && product.cities.length > 0) {
                hasSwitchedCity.current = true;
                setSelectedCityId(product.cities[0].id);
                dismissCitySelection();
            }
        }
    }, [product, loading, needsCitySelection, setSelectedCityId, dismissCitySelection]);

    useEffect(() => {
        // Когда товар загружен, открываем модальное окно через глобальный контекст
        if (product && !loading && !hasOpenedModal.current) {
            hasOpenedModal.current = true;
            openProductModal(product);
        }
    }, [product, loading, openProductModal]);

    // Сбрасываем флаги при изменении productId
    useEffect(() => {
        hasOpenedModal.current = false;
        hasSwitchedCity.current = false;
    }, [productId]);

    return (
        <>
            {/* Schema.org разметка для поисковиков (невидима для пользователей) */}
            <ProductSchema product={product} />
            <HomePage />
        </>
    );
};

export default ProductPage;

