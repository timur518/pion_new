/**
 * CategoriesList - Чистый компонент списка категорий
 * Используется как в сайдбаре на десктопе, так и в модальном окне на мобильных
 */

import React from 'react';
import { Link } from 'react-router-dom';
import { useCategories } from '@/hooks';

const BUDGET_CATEGORIES = [
    { id: 5, label: 'до 3000р' },
    { id: 6, label: 'до 5000р' },
    { id: 7, label: 'до 8000р' },
    { id: 8, label: 'до 10 000р' },
];
const BUDGET_CATEGORY_IDS = new Set(BUDGET_CATEGORIES.map(({ id }) => id));

interface CategoriesListProps {
    onCategoryClick?: (categoryId: number) => void;
    selectedCategoryId?: number;
}

const CategoriesList: React.FC<CategoriesListProps> = ({ onCategoryClick, selectedCategoryId }) => {
    const { categories, loading } = useCategories();

    if (loading) {
        return (
            <ul className="categories-list">
                {[1, 2, 3, 4, 5].map((i) => (
                    <li key={i} className="category-skeleton">
                        <div className="flex items-center gap-2.5">
                            <div className="category-skeleton-image" />
                            <div className="category-skeleton-text" />
                        </div>
                    </li>
                ))}
            </ul>
        );
    }

    const budgetCategories = BUDGET_CATEGORIES.flatMap(({ id, label }) => {
        const category = categories.find((item) => item.id === id);

        return category ? [{ category, label }] : [];
    });
    const regularCategories = categories.filter((category) => !BUDGET_CATEGORY_IDS.has(category.id));

    return (
        <div className="categories-list-container">
            <section className="budget-categories" aria-label="Категории товаров">
                <h2 className="categories-title">Категории товаров</h2>
                <p className="budget-categories-title">По бюджету:</p>
                <div className="budget-categories-buttons">
                    {budgetCategories.map(({ category, label }) => (
                        <Link
                            key={category.id}
                            to={`/category/${category.slug}`}
                            className="budget-category-button"
                            aria-current={selectedCategoryId === category.id ? 'true' : undefined}
                            onClick={() => onCategoryClick?.(category.id)}
                        >
                            {label}
                        </Link>
                    ))}
                </div>
            </section>

            <ul className="categories-list">
                {regularCategories.map((category) => (
                    <li key={category.id} className="category-item">
                        <Link
                            to={`/category/${category.slug}`}
                            className="category-button"
                            aria-label={category.name}
                            aria-current={selectedCategoryId === category.id ? 'true' : undefined}
                            onClick={() => onCategoryClick?.(category.id)}
                        >
                            {/* Картинка категории - круглая 32x32px */}
                            {category.menu_image ? (
                                <img
                                    className="category-image"
                                    alt=""
                                    src={category.menu_image}
                                />
                            ) : (
                                <span className="category-placeholder">
                                    🌸
                                </span>
                            )}

                            {/* Название категории */}
                            <span className="category-name">
                                {category.name}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </div>
    );
};

export default CategoriesList;
