/**
 * CategoriesSidebar - Боковая панель с категориями для десктопа
 * Обёртка для CategoriesList с десктопными стилями
 * Дизайн из Figma: формат 262x605px, закругленные углы 24px
 */

import React, { useEffect, useRef } from 'react';
import CategoriesList from './CategoriesList';

interface CategoriesSidebarProps {
    onCategoryClick?: (categoryId: number) => void;
    selectedCategoryId?: number;
}

const CategoriesSidebar: React.FC<CategoriesSidebarProps> = ({ onCategoryClick, selectedCategoryId }) => {
    const navigationRef = useRef<HTMLElement>(null);

    useEffect(() => {
        const navigation = navigationRef.current;

        if (!navigation) {
            return;
        }

        let previousScrollY = window.scrollY;

        const syncCategoryScroll = () => {
            const currentScrollY = window.scrollY;
            const scrollDelta = currentScrollY - previousScrollY;
            previousScrollY = currentScrollY;

            if (navigation.scrollHeight > navigation.clientHeight) {
                navigation.scrollTop += scrollDelta;
            }
        };

        window.addEventListener('scroll', syncCategoryScroll, { passive: true });

        return () => window.removeEventListener('scroll', syncCategoryScroll);
    }, []);

    return (
        <div className="categories-sidebar">
            <nav
                ref={navigationRef}
                className="categories-nav"
                role="navigation"
                aria-label="Категории товаров"
            >
                <CategoriesList
                    onCategoryClick={onCategoryClick}
                    selectedCategoryId={selectedCategoryId}
                />
            </nav>
        </div>
    );
};

export default CategoriesSidebar;
