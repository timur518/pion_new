/**
 * useStores Hook
 * Хук для работы с магазинами
 */

import { useState, useEffect } from 'react';
import { storeService } from '@/api/services';
import { Store, StoreDetail, StoreParams } from '@/api/types';

export const useStores = (params?: StoreParams) => {
    const [stores, setStores] = useState<Store[]>([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        let cancelled = false;

        const fetchStores = async () => {
            try {
                setLoading(true);
                const data = await storeService.getStores(params);
                if (!cancelled) {
                    setStores(data);
                    setError(null);
                }
            } catch (err: any) {
                if (!cancelled) {
                    setError(err.message || 'Ошибка загрузки магазинов');
                }
            } finally {
                if (!cancelled) {
                    setLoading(false);
                }
            }
        };

        fetchStores();

        return () => {
            cancelled = true;
        };
    }, [params?.city_id]);

    return { stores, loading, error };
};

export const useStore = (id: number | null) => {
    const [store, setStore] = useState<StoreDetail | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        let cancelled = false;

        const fetchStore = async () => {
            if (!id) {
                setStore(null);
                setLoading(false);
                return;
            }

            try {
                setLoading(true);
                const data = await storeService.getStore(id);
                if (!cancelled) {
                    setStore(data);
                    setError(null);
                }
            } catch (err: any) {
                if (!cancelled) setError(err.message || 'Ошибка загрузки магазина');
            } finally {
                if (!cancelled) setLoading(false);
            }
        };

        fetchStore();

        return () => { cancelled = true; };
    }, [id]);

    return { store, loading, error };
};

