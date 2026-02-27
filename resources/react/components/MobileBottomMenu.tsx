/**
 * MobileBottomMenu - Нижнее меню для мобильных устройств
 *
 * Sticky меню внизу экрана с тремя пунктами:
 * - Профиль
 * - Каталог
 * - Корзина (с суммой или надписью "Корзина")
 */

import React from 'react';

interface MobileBottomMenuProps {
    cartItemsCount: number;
    cartTotal: number;
    onProfileClick: () => void;
    onCatalogClick: () => void;
    onCartClick: () => void;
}

const MobileBottomMenu: React.FC<MobileBottomMenuProps> = ({
    cartItemsCount,
    cartTotal,
    onProfileClick,
    onCatalogClick,
    onCartClick,
}) => {
    return (
        <div className="mobile-bottom-menu">
            <div className="mobile-bottom-menu-content">
                {/* Профиль */}
                <button
                    className="mobile-bottom-menu-item"
                    onClick={onProfileClick}
                    aria-label="Профиль"
                >

                    <svg width="17" height="18" viewBox="0 0 17 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M5.49844 8.28529C4.66615 7.45588 4.25 6.45882 4.25 5.29412V1.58824C4.25 1.14706 4.40512 0.772235 4.71537 0.463765C5.02562 0.155294 5.40175 0.000705882 5.84375 0C6.10937 0 6.3619 0.0617649 6.60131 0.185294C6.84073 0.308824 7.03092 0.485294 7.17187 0.714706C7.31354 0.485294 7.50408 0.308824 7.7435 0.185294C7.98292 0.0617649 8.23508 0 8.5 0C8.76492 0 9.01744 0.0617649 9.25756 0.185294C9.49769 0.308824 9.68787 0.485294 9.82812 0.714706C9.96979 0.485294 10.1603 0.308824 10.3997 0.185294C10.6392 0.0617649 10.8913 0 11.1562 0C11.599 0 11.9754 0.154588 12.2857 0.463765C12.5959 0.772941 12.7507 1.14776 12.75 1.58824V5.29412C12.75 6.45882 12.3339 7.45588 11.5016 8.28529C10.6693 9.11471 9.66875 9.52941 8.5 9.52941C7.33125 9.52941 6.33073 9.11471 5.49844 8.28529ZM0 15.8824V15.0353C0 14.4353 0.155125 13.884 0.465375 13.3814C0.775625 12.8788 1.18717 12.4948 1.7 12.2294C2.79792 11.6824 3.91354 11.2722 5.04687 10.9991C6.18021 10.7259 7.33125 10.5889 8.5 10.5882C9.66875 10.5875 10.8198 10.7245 11.9531 10.9991C13.0865 11.2736 14.2021 11.6838 15.3 12.2294C15.8135 12.4941 16.2254 12.8781 16.5357 13.3814C16.8459 13.8847 17.0007 14.436 17 15.0353V15.8824C17 16.4647 16.7921 16.9634 16.3763 17.3785C15.9605 17.7935 15.4601 18.0007 14.875 18H2.125C1.54062 18 1.04054 17.7928 0.62475 17.3785C0.208958 16.9641 0.000708333 16.4654 0 15.8824Z" fill="#FEFEFE"/>
                    </svg>

                    <span className="mobile-bottom-menu-label">Профиль</span>
                </button>

                {/* Каталог */}
                <button
                    className="mobile-bottom-menu-item"
                    onClick={onCatalogClick}
                    aria-label="Каталог"
                >
                    <img
                        src="/images/icons/menu.svg"
                        alt="Каталог"
                    />
                    <span className="mobile-bottom-menu-label">Каталог</span>
                </button>

                {/* Корзина */}
                <button
                    className="mobile-bottom-menu-cart"
                    onClick={onCartClick}
                    aria-label="Корзина"
                >
                    <img
                        src="/images/icons/cartmenu.svg"
                        alt="Корзина"
                        className="mobile-bottom-menu-cart-icon"
                    />
                    <span className="mobile-bottom-menu-cart-label">
                        {cartTotal > 0 ? `${cartTotal.toLocaleString('ru-RU')} ₽` : 'Корзина'}
                    </span>
                </button>
            </div>
        </div>
    );
};

export default MobileBottomMenu;

