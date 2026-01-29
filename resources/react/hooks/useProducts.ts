/**
 * useProducts Hook
 * Хук для работы с товарами
 */

import { useState, useEffect, useCallback } from 'react';
import { productService } from '@/api/services';
import { Product, ProductDetail, ProductParams } from '@/api/types';

export const useProducts = (params?: ProductParams, options?: { enabled?: boolean }) => {
    const [products, setProducts] = useState<Product[]>([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    // По умолчанию enabled = true
    const enabled = options?.enabled ?? true;

    const fetchProducts = useCallback(async () => {
        if (!enabled) {
            return;
        }
        try {
            setLoading(true);
            const data = await productService.getProducts(params);
            setProducts(data);
            setError(null);
        } catch (err: any) {
            setError(err.message || 'Ошибка загрузки товаров');
        } finally {
            setLoading(false);
        }
    }, [JSON.stringify(params), enabled]);

    useEffect(() => {
        if (enabled) {
            fetchProducts();
        }
    }, [fetchProducts, enabled]);

    return { products, loading: enabled ? loading : true, error, refetch: fetchProducts };
};

export const useProduct = (id: number) => {
    const [product, setProduct] = useState<ProductDetail | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        const fetchProduct = async () => {
            try {
                setLoading(true);
                const data = await productService.getProduct(id);
                setProduct(data);
                setError(null);
            } catch (err: any) {
                setError(err.message || 'Ошибка загрузки товара');
            } finally {
                setLoading(false);
            }
        };

        if (id) {
            fetchProduct();
        }
    }, [id]);

    return { product, loading, error };
};

