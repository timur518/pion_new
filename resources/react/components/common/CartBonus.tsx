const pluralRules = new Intl.PluralRules('ru-RU');
const bonusUnits: Partial<Record<Intl.LDMLPluralRule, string>> = { one: 'балл', few: 'балла' };

export default function CartBonus({ points, badge = false }: { points: number; badge?: boolean }) {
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
