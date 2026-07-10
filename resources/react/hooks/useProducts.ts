/**
 * useProducts Hook
 * Хук для работы с товарами
 */

import { useState, useEffect, useCallback, useRef } from 'react';
import { productService } from '@/api/services';
import { Product, ProductDetail, ProductParams } from '@/api/types';

export const useProducts = (params?: ProductParams, options?: { enabled?: boolean }) => {
    const [products, setProducts] = useState<Product[]>([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const requestIdRef = useRef(0);

    // По умолчанию enabled = true
    const enabled = options?.enabled ?? true;

    const fetchProducts = useCallback(async () => {
        if (!enabled) {
            return;
        }
        const requestId = ++requestIdRef.current;

        try {
            setLoading(true);
            const data = await productService.getProducts(params);
            if (requestId !== requestIdRef.current) {
                return;
            }
            setProducts(data);
            setError(null);
        } catch (err: any) {
            if (requestId !== requestIdRef.current) {
                return;
            }
            setError(err.message || 'Ошибка загрузки товаров');
        } finally {
            if (requestId === requestIdRef.current) {
                setLoading(false);
            }
        }
    }, [JSON.stringify(params), enabled]);

    useEffect(() => {
        if (enabled) {
            fetchProducts();
        }

        return () => {
            requestIdRef.current += 1;
        };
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
