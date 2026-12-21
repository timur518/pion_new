import { useSettings } from '@/contexts/SettingsContext';

interface ProductBonusBadgeProps {
    points?: number;
    variant: 'catalog' | 'modal';
}

export default function ProductBonusBadge({ points, variant }: ProductBonusBadgeProps) {
    const { settings, loading, error } = useSettings();

    if (loading || error || settings?.bonus_enabled !== true || points === undefined || points <= 0) {
        return null;
    }

    const formattedPoints = points.toLocaleString('ru-RU');

    return (
        <span className={`product-bonus-badge product-bonus-badge--${variant}`} title={`Бонусы за одну единицу: ${formattedPoints}`}>
            +{variant === 'modal' ? ' ' : ''}{formattedPoints} Б
        </span>
    );
}
