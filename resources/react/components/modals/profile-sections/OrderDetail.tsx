/**
 * OrderDetail - Подраздел просмотра деталей заказа
 * Используется внутри ProfileModal
 */

import React from 'react';
import { useOrder } from '@/hooks';
import { Order, OrderBonusOperation } from '@/api/types';
import { Telegram } from '@/components/icons';
import { OrderDetailSkeleton } from './ProfilePopupSkeletons';
import inprocessIcon from '/public/images/icons/inprocess.svg';
import completedIcon from '/public/images/icons/completed.svg';
import cancelledIcon from '/public/images/icons/cancelled.svg';
import hourglassIcon from '/public/images/icons/hourglass.svg';
import maxIcon from '/public/images/icons/max.svg';

interface OrderDetailProps {
    orderId: number;
    previewOrder?: Order;
    showBonuses: boolean;
    onBack: () => void;
}

const formatRubles = (value: string | number) => `${Number(value).toLocaleString('ru-RU')} ₽`;

const bonusLabel = ({ operation, status }: OrderBonusOperation): string => {
    if (operation === 'credit') {
        if (status === 'pending') return 'Начислится бонусов';
        return status === 'approved' ? 'Начислено бонусов' : 'Отозвано бонусов';
    }

    if (status === 'pending') return 'Зарезервировано бонусов';
    return status === 'approved' ? 'Списано бонусов' : 'Возвращено бонусов';
};

const OrderDetail: React.FC<OrderDetailProps> = ({ orderId, previewOrder, showBonuses, onBack }) => {
    const { order, loading, error } = useOrder(orderId);

    // Показываем скелетон во время загрузки
    if (loading) {
        return <OrderDetailSkeleton order={previewOrder} showBonuses={showBonuses} />;
    }

    const getStatusText = (status: Order['status']) => {
        const statusMap = {
            new: 'На подтверждении',
            processing: 'В обработке',
            assembling: 'Собирается',
            awaiting_delivery: 'Ожидает доставку',
            delivering: 'Доставляется',
            completed: 'Завершен',
            cancelled: 'Отменен',
        };
        return statusMap[status] || status;
    };

    const getStatusColor = (status: Order['status']) => {
        const colorMap = {
            new: '#87CEEB',
            processing: '#FFAE17',
            assembling: '#FFAE17',
            awaiting_delivery: '#FFAE17',
            delivering: '#FFAE17',
            completed: '#75AC7D',
            cancelled: '#737373',
        };
        return colorMap[status] || '#737373';
    };

    const getStatusIcon = (status: Order['status']) => {
        if (status === 'new') {
            return hourglassIcon;
        } else if (status === 'completed') {
            return completedIcon;
        } else if (status === 'cancelled') {
            return cancelledIcon;
        } else {
            return inprocessIcon;
        }
    };

    const getDeliveryTypeText = (deliveryType: Order['delivery_type']) => {
        return deliveryType === 'delivery' ? 'Доставка' : 'Самовывоз';
    };

    const formatDeliveryDate = (dateString: string) => {
        const date = new Date(dateString);
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();
        return `${day}.${month}.${year}`;
    };

    return (
        <div className="profile-section-container hide-scrollbar">
            {/* Шапка с кнопкой назад */}
            <div className="profile-modal-header">
                <button onClick={onBack} className="profile-modal-back btn-circle-35 bg-white">
                    <svg width="8" height="14" viewBox="0 0 8 14" fill="none">
                        <path d="M7 1L1 7L7 13" stroke="#222222" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
                    </svg>
                </button>
                <h2 className="profile-modal-title">
                    {order ? `Заказ №${order.order_number}` : 'Заказ'}
                </h2>
                <div style={{ width: '35px' }}></div>
            </div>

            {/* Контент */}
            <div className="profile-section-content">
                {error && (
                    <div className="profile-section-error error-message">
                        {error}
                    </div>
                )}

                {order ? (
                    <div className="order-detail-content">
                        {/* Кружочек статуса */}
                        <div className="order-detail-status-badge-wrapper">
                            <div
                                className="order-detail-status-badge"
                                style={{ backgroundColor: getStatusColor(order.status) }}
                            >
                                <img
                                    src={getStatusIcon(order.status)}
                                    alt={getStatusText(order.status)}
                                    style={{ maxWidth: '10px', height: 'auto' }}
                                />
                            </div>
                        </div>

                        {/* Статус заказа */}
                        <div className="order-detail-status-text">
                            {getStatusText(order.status)}
                        </div>

                        {/* Информация о доставке (скрываем для отменённых) */}
                        {order.status !== 'cancelled' && (
                            <div className="order-detail-delivery-info">
                                {order.status !== 'completed' ? (
                                    order.delivery_type === 'pickup'
                                        ? <>Заберите заказ {formatDeliveryDate(order.delivery_date)}</>
                                        : <>Будет доставлен {formatDeliveryDate(order.delivery_date)}</>
                                ) : (
                                    order.delivery_type === 'pickup'
                                        ? <>Самовывоз {formatDeliveryDate(order.delivery_date)}</>
                                        : <>Доставлен {formatDeliveryDate(order.delivery_date)}</>
                                )}
                                {order.delivery_time && (
                                    <>
                                        <br />{order.delivery_time}
                                    </>
                                )}
                            </div>
                        )}

                        {/* Информация о заказе */}
                        <div className="order-detail-section white-block">
                            <h3 className="order-detail-section-title">Информация о заказе</h3>
                            <div className="order-detail-info-list">
                                <div className="order-detail-info-row">
                                    <label className="order-detail-info-label">Тип доставки</label>
                                    <div className="order-detail-info-value">{getDeliveryTypeText(order.delivery_type)}</div>
                                </div>
                                {order.recipient_name && (
                                    <div className="order-detail-info-row">
                                        <label className="order-detail-info-label">Получатель</label>
                                        <div className="order-detail-info-value">{order.recipient_name}</div>
                                    </div>
                                )}
                                {order.recipient_phone && (
                                    <div className="order-detail-info-row">
                                        <label className="order-detail-info-label">Телефон получателя</label>
                                        <div className="order-detail-info-value">{order.recipient_phone}</div>
                                    </div>
                                )}
                                {order.delivery_address && (
                                    <div className="order-detail-info-row">
                                        <label className="order-detail-info-label">Адрес доставки</label>
                                        <div className="order-detail-info-value">{order.delivery_address}</div>
                                    </div>
                                )}
                                {order.comment && (
                                    <div className="order-detail-info-row">
                                        <label className="order-detail-info-label">Комментарий к заказу</label>
                                        <div className="order-detail-info-value">{order.comment}</div>
                                    </div>
                                )}
                                <div className="order-detail-info-row">
                                    <label className="order-detail-checkbox-label">
                                        <input
                                            type="checkbox"
                                            checked={order.is_anonymous}
                                            disabled
                                            className="order-detail-checkbox"
                                        />
                                        <span className="order-detail-checkbox-text">Анонимный заказ</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        {/* Содержимое заказа */}
                        <div className="order-detail-section white-block">
                            <h3 className="order-detail-section-title">Содержимое заказа</h3>
                            <div className="order-detail-items">
                                {order.items.map((item, index) => (
                                    <React.Fragment key={item.id}>
                                        <div className="order-detail-item">
                                            {item.product?.images?.[0] && (
                                                <img
                                                    src={item.product.images[0].url}
                                                    alt={item.product_name}
                                                    className="order-detail-item-image"
                                                />
                                            )}
                                            <div className="order-detail-item-info">
                                                <div className="order-detail-item-name">{item.product_name}</div>
                                                <div className="order-detail-item-quantity">
                                                    {item.quantity} шт
                                                </div>
                                            </div>
                                            <div className="order-detail-item-price">
                                                {formatRubles(item.total)}
                                            </div>
                                        </div>
                                        {index < order.items.length - 1 && (
                                            <div className="order-detail-item-divider" />
                                        )}
                                    </React.Fragment>
                                ))}
                            </div>

                            {/* Итого */}
                            <div className="order-detail-totals">
                                <div className="order-detail-total-row">
                                    <span>Доставка:</span>
                                    <span>{formatRubles(order.delivery_cost)}</span>
                                </div>
                                {parseFloat(order.discount) > 0 && (
                                    <div className="order-detail-total-row">
                                        <span>Скидка:</span>
                                        <span>{formatRubles(order.discount)}</span>
                                    </div>
                                )}
                                {showBonuses && [...(order.bonuses ?? [])]
                                    .sort((a, b) => a.operation.localeCompare(b.operation))
                                    .map(operation => {
                                        const points = operation.status === 'cancelled'
                                            ? Math.abs(operation.reversal_delta ?? 0)
                                            : operation.points;
                                        if (points === 0) return null;

                                        return (
                                            <div key={operation.operation} className="order-detail-total-row">
                                                <span>{bonusLabel(operation)}:</span>
                                                <span>{points.toLocaleString('ru-RU')} Б</span>
                                            </div>
                                        );
                                    })}
                                <div className="order-detail-total-row order-detail-total-final">
                                    <span>Итого:</span>
                                    <span>{formatRubles(order.total)}</span>
                                </div>
                            </div>
                        </div>

                        {/* Вопросы по заказу */}
                        <div className="order-detail-support">
                            <h3 className="order-detail-support-title">Вопросы по заказу</h3>
                            <div className="order-detail-support-buttons">
                                {order.store?.social_links?.max_chat && (
                                    <a
                                        href={order.store.social_links.max_chat}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="order-detail-support-button"
                                        title="Max"
                                    >
                                        <div className="order-detail-support-icon">
                                            <img src={maxIcon} alt="Max" />
                                        </div>
                                    </a>
                                )}
                                {order.store?.social_links?.telegram_chat && (
                                    <a
                                        href={order.store.social_links.telegram_chat}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="order-detail-support-button"
                                        title="Telegram"
                                    >
                                        <div className="order-detail-support-icon">
                                            <Telegram />
                                        </div>
                                    </a>
                                )}
                            </div>
                        </div>
                    </div>
                ) : (
                    <div className="profile-section-empty">
                        <p className="profile-section-empty-text">Заказ не найден</p>
                    </div>
                )}
            </div>
        </div>
    );
};

export default OrderDetail;

