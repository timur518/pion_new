/**
 * ProductCard - Карточка товара
 *
 * Отображает информацию о товаре:
 * - Первая фотография товара
 * - На картинке: размер скидки и один тег
 * - Название товара
 * - Цена без скидки (зачеркнутая)
 * - Цена со скидкой
 * - Кнопка "Добавить в корзину"
 */

import React from 'react';
import { Link } from 'react-router-dom';
import { Product } from '@/api/types';
import { useCart } from '@/hooks';

interface ProductCardProps {
    product: Product;
    onAddToCart?: (product: Product) => void;
    onClick?: (product: Product) => void;
}

const ProductCard: React.FC<ProductCardProps> = ({ product, onAddToCart, onClick }) => {
    const { items, removeItem, updateQuantity } = useCart();

    // Проверяем, есть ли товар в корзине и берём количество
    const cartItem = items.find(item => item.id === product.id);
    const isInCart = !!cartItem;
    const cartQuantity = cartItem?.quantity ?? 0;

    // Вычисляем процент скидки
    const hasDiscount = product.sale_price && parseFloat(product.sale_price) < parseFloat(product.price);
    const discountPercent = hasDiscount
        ? Math.round(((parseFloat(product.price) - parseFloat(product.sale_price!)) / parseFloat(product.price)) * 100)
        : 0;

    // Приоритет: тег без пометки "Это повод?", иначе первый попавшийся
    const firstTag = product.tags?.length > 0
        ? (product.tags.find(t => !t.is_occasion) ?? product.tags[0])
        : null;

    // Берем первую категорию для формирования URL
    const firstCategory = product.categories?.length > 0 ? product.categories[0] : null;
    const productUrl = firstCategory ? `/${firstCategory.slug}/${product.id}` : '#';

    const handleCardClick = (e: React.MouseEvent) => {
        if (onClick) {
            e.preventDefault();
            onClick(product);
        }
    };

    const handleAdd = (e: React.MouseEvent) => {
        e.preventDefault();
        e.stopPropagation();
        if (isInCart) {
            updateQuantity(product.id, cartQuantity + 1);
        } else if (onAddToCart) {
            onAddToCart(product);
        }
    };

    const handleDecrease = (e: React.MouseEvent) => {
        e.preventDefault();
        e.stopPropagation();
        if (cartQuantity <= 1) {
            removeItem(product.id);
        } else {
            updateQuantity(product.id, cartQuantity - 1);
        }
    };

    return (
        <Link
            to={productUrl}
            className="product-card"
            onClick={handleCardClick}
        >
            {/* Изображение с бейджами */}
            <div className="product-image-container">
                {product.image ? (
                    <img
                        src={product.image}
                        alt={product.name}
                        className="product-image"
                    />
                ) : (
                    <div className="product-image-placeholder">
                        🌸
                    </div>
                )}

                {/* Бейджи на картинке */}
                <div className="product-tags">
                    {firstTag && (
                        <div
                            className="product-tag"
                            style={{ backgroundColor: firstTag.color }}
                        >
                            {firstTag.name}
                        </div>
                    )}
                    {hasDiscount && (
                        <div className="product-discount-tag">
                            -{discountPercent}%
                        </div>
                    )}
                </div>

                {/* Кнопка корзины (снизу справа на фото) */}
                <button
                    className={`product-cart-btn ${isInCart ? 'active' : ''}`}
                    onClick={handleAdd}
                >
                    {isInCart ? (
                        <>
                            <span className="product-cart-btn-ctrl" onClick={handleDecrease}>−</span>
                            <span className="product-cart-btn-qty">{cartQuantity}</span>
                            <span className="product-cart-btn-ctrl">+</span>
                        </>
                    ) : (
                        <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5.5 1V10M1 5.5H10" stroke="#CF0025" strokeWidth="1.5" strokeLinecap="round"/>
                        </svg>
                    )}
                </button>
            </div>

            {/* Информация о товаре */}
            <div className="product-info">
                <h3 className="product-name">
                    {product.name}
                </h3>

                {/* Цены */}
                <div className="product-prices">
                    {hasDiscount && (
                        <span className="product-price-old">
                            {parseFloat(product.price).toLocaleString('ru-RU')} ₽
                        </span>
                    )}
                    <span className="product-price-sale">
                        {parseFloat(product.sale_price || product.price).toLocaleString('ru-RU')} ₽
                    </span>
                </div>
            </div>
        </Link>
    );
};

export default ProductCard;

