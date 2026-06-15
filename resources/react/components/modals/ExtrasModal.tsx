/**
 * ExtrasModal - Модальное окно с доп товарами
 * 2 колонки: Открытки (cat 21) | Игрушки (cat 24)
 * Открывается после добавления товара в корзину (кроме самих доп товаров)
 */

import React from 'react';
import Modal from './Modal';
import { Product } from '@/api/types';
import { useCart } from '@/hooks';
import ProductCard from '../blocks/ProductCard';

interface ExtrasModalProps {
    isOpen: boolean;
    onClose: () => void;
    cards: Product[];
    toys: Product[];
    cardsLoading: boolean;
    toysLoading: boolean;
}

const EXTRAS_CATEGORY_IDS = [21, 22, 23, 24];

const ExtrasModal: React.FC<ExtrasModalProps> = ({ isOpen, onClose, cards, toys, cardsLoading, toysLoading }) => {
    const { addItem } = useCart();

    const handleAddToCart = (product: any) => {
        addItem({
            id: product.id,
            name: product.name,
            price: product.sale_price || product.price,
            ...(product.sale_price ? { original_price: product.price } : {}),
            quantity: 1,
            image: product.image,
        });
    };

    return (
        <Modal isOpen={isOpen} onClose={onClose} size="full" mobileSlideUp={true} title="Улучшить подарок">
            <div className="extras-modal-wrapper">
                <div className="extras-modal-content">
                    {/* Колонка 1: Открытки */}
                    <div className="extras-modal-column">
                        <div className="extras-modal-column-header">
                            <h3 className="extras-modal-column-title">Открытки</h3>
                        </div>
                        <div className="extras-modal-grid">
                            {cardsLoading ? (
                                <div className="extras-modal-loading">Загрузка...</div>
                            ) : (
                                cards.map((product) => (
                                    <ProductCard
                                        key={product.id}
                                        product={product}
                                        onClick={() => {}}
                                        onAddToCart={handleAddToCart}
                                    />
                                ))
                            )}
                        </div>
                    </div>

                    {/* Колонка 2: Игрушки */}
                    <div className="extras-modal-column">
                        <div className="extras-modal-column-header">
                            <h3 className="extras-modal-column-title">Игрушки</h3>
                        </div>
                        <div className="extras-modal-grid">
                            {toysLoading ? (
                                <div className="extras-modal-loading">Загрузка...</div>
                            ) : (
                                toys.map((product) => (
                                    <ProductCard
                                        key={product.id}
                                        product={product}
                                        onClick={() => {}}
                                        onAddToCart={handleAddToCart}
                                    />
                                ))
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </Modal>
    );
};

export { EXTRAS_CATEGORY_IDS };
export default ExtrasModal;
