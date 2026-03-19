/**
 * PromoBlock - Промоблок для сетки товаров
 * Предлагает собрать индивидуальный букет через мессенджер
 */

import React from 'react';
import { useCity, useStores } from '@/hooks';
import { Telegram } from '@/components/icons';
import maxIcon from '/public/images/icons/max.svg';

const PromoBlock: React.FC = () => {
    const { selectedCityId, selectedStoreId } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });

    const effectiveStoreId = selectedStoreId || (stores.length > 0 ? stores[0].id : null);
    const currentStore = stores.find(s => s.id === effectiveStoreId) || (stores.length > 0 ? stores[0] : null);

    const hasTelegram = !!currentStore?.social_links?.telegram_chat;
    const hasMax = !!currentStore?.social_links?.max_chat;

    if (!hasTelegram && !hasMax) return null;

    return (
        <div className="promo-block">
            <div className="promo-block-content">
                <h3 className="promo-block-title">Собрать<br />свой букет</h3>
                <p className="promo-block-subtitle">
                    Напишите нам в мессенджер, <br />и мы соберём букет <br />специально для вас
                </p>
                <div className="promo-block-buttons">
                    {hasTelegram && (
                        <a
                            href={currentStore!.social_links.telegram_chat!}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="promo-block-button"
                            title="Telegram"
                        >
                            <Telegram className="promo-block-icon" />
                        </a>
                    )}
                    {hasMax && (
                        <a
                            href={currentStore!.social_links.max_chat!}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="promo-block-button"
                            title="Max"
                        >
                            <img src={maxIcon} alt="Max" className="promo-block-icon" />
                        </a>
                    )}
                </div>
            </div>
        </div>
    );
};

export default PromoBlock;

