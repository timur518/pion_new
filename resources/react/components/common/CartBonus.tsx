import { useAuth } from '@/hooks/useAuth';
import { useSettings } from '@/contexts/SettingsContext';

const pluralRules = new Intl.PluralRules('ru-RU');
const bonusUnits: Partial<Record<Intl.LDMLPluralRule, string>> = { one: 'балл', few: 'балла' };

export default function CartBonus({ points, badge = false }: { points: number; badge?: boolean }) {
    const { user, loading: authLoading } = useAuth();
    const { settings, loading: settingsLoading, error: settingsError } = useSettings();
    const welcomePoints = !badge && !user && !authLoading && !settingsLoading && !settingsError &&
        settings?.bonus_enabled === true ? settings.bonus_welcome_points ?? 0 : 0;

    if (welcomePoints > 0) {
        return <div className="cart-bonus-notice">Получите +{welcomePoints.toLocaleString('ru-RU')} Б за первый заказ</div>;
    }

    if (points <= 0) return null;

    const formattedPoints = points.toLocaleString('ru-RU');
    if (badge) {
        return <span className="product-bonus-badge product-bonus-badge--modal">+{formattedPoints} Б</span>;
    }

    return (
        <div className="cart-bonus-notice">
            Получите +{formattedPoints} {bonusUnits[pluralRules.select(points)] ?? 'баллов'} за заказ
        </div>
    );
}
