import React from 'react';
import { Order } from '@/api/types';

const Line = ({ width, height = 13 }: { width: number | string; height?: number }) => (
    <div className="profile-popup-skeleton-shape" style={{ width, height }} />
);

export const ProfileHomeSkeleton = ({ showBonuses }: { showBonuses: boolean }) => (
    <div className="profile-modal-container hide-scrollbar" aria-hidden="true">
        <div className="profile-modal-header profile-modal-header-profile">
            <Line width="48%" height={24} />
            <div className="profile-section-skeleton-back" />
        </div>
        <div className="profile-modal-phone-section">
            <Line width={126} />
            <Line width={145} />
        </div>
        {showBonuses && (
            <div className="profile-modal-section">
                <div className="white-block profile-modal-bonus">
                    <div className="profile-popup-skeleton-shape profile-modal-bonus-icon" />
                    <div className="profile-popup-skeleton-stack">
                        <Line width={94} />
                        <Line width={117} height={23} />
                    </div>
                </div>
            </div>
        )}
        <div className="profile-modal-section">
            <div className="white-block profile-modal-orders-wrapper">
                <Line width={118} />
                <div className="profile-popup-skeleton-row">
                    <Line width={64} height={64} />
                    <div className="profile-popup-skeleton-stack">
                        <Line width={94} />
                        <Line width={130} />
                        <Line width={105} />
                    </div>
                </div>
                <Line width="100%" height={44} />
            </div>
        </div>
        <div className="profile-modal-section">
            <div className="white-block profile-modal-addresses-wrapper">
                <Line width={92} />
                <Line width="76%" height={28} />
                <Line width="100%" height={44} />
            </div>
        </div>
        <div className="profile-modal-section">
            <div className="white-block profile-modal-support-wrapper">
                <Line width={124} />
                <div className="profile-modal-support">
                    <Line width="48%" height={46} />
                    <Line width="48%" height={46} />
                </div>
            </div>
        </div>
        <div className="profile-modal-section">
            <div className="white-block profile-modal-legal-wrapper">
                <Line width={172} />
                <div className="profile-modal-legal">
                    {[165, 104, 151, 107, 120].map(width => <Line key={width} width={width} />)}
                </div>
            </div>
        </div>
        <div className="profile-popup-skeleton-centered"><Line width={116} height={20} /></div>
    </div>
);

export const OrderDetailSkeleton = ({ order, showBonuses }: { order?: Order; showBonuses: boolean }) => {
    const bonusCount = showBonuses ? (order?.bonuses ?? []).filter(
        operation => operation.status !== 'cancelled' || (operation.reversal_delta ?? 0) !== 0,
    ).length : 0;
    const totalRows = 1 + (Number(order?.discount) > 0 ? 1 : 0) + bonusCount;

    return (
        <div className="profile-section-container hide-scrollbar" aria-hidden="true">
            <div className="profile-modal-header">
                <div className="profile-section-skeleton-back" />
                <Line width={126} height={21} />
                <div style={{ width: 35 }} />
            </div>
            <div className="profile-section-content">
                <div className="order-detail-content">
                    <div className="order-detail-status-badge-wrapper">
                        <div className="order-detail-status-badge profile-popup-skeleton-shape" />
                    </div>
                    <div className="profile-popup-skeleton-centered"><Line width={136} height={17} /></div>
                    {order?.status !== 'cancelled' && (
                        <div className="order-detail-delivery-info profile-popup-skeleton-centered">
                            <Line width={151} height={order?.delivery_time ? 32 : 16} />
                        </div>
                    )}
                    <div className="order-detail-section white-block">
                        <h3 className="order-detail-section-title"><Line width={162} /></h3>
                        <div className="order-detail-info-list">
                            {(order
                                ? [true, order.recipient_name, order.recipient_phone, order.delivery_address, order.comment]
                                : [true, true, true, true]
                            ).filter(Boolean).map((_, index) => (
                                <div key={index} className="order-detail-info-row profile-popup-skeleton-stack">
                                    <Line width={104} height={11} />
                                    <Line width="53%" height={15} />
                                </div>
                            ))}
                            <Line width={125} height={18} />
                        </div>
                    </div>
                    <div className="order-detail-section white-block">
                        <h3 className="order-detail-section-title"><Line width={143} /></h3>
                        <div className="order-detail-items">
                            {(order?.items ?? [null]).map((item, index, items) => (
                                <React.Fragment key={item?.id ?? index}>
                                    <div className="order-detail-item">
                                        {(!item || item.product?.images?.[0]) && <Line width={60} height={60} />}
                                        <div className="order-detail-item-info profile-popup-skeleton-stack">
                                            <Line width="73%" />
                                            <Line width={40} />
                                        </div>
                                        <Line width={58} />
                                    </div>
                                    {index < items.length - 1 && <div className="order-detail-item-divider" />}
                                </React.Fragment>
                            ))}
                        </div>
                        <div className="order-detail-totals">
                            {Array.from({ length: totalRows }, (_, index) => (
                                <div key={index} className="order-detail-total-row">
                                    <Line width={102} />
                                    <Line width={56} />
                                </div>
                            ))}
                            <div className="order-detail-total-row order-detail-total-final">
                                <Line width={50} height={17} />
                                <Line width={78} height={17} />
                            </div>
                        </div>
                    </div>
                    <div className="order-detail-support">
                        <h3 className="order-detail-support-title"><Line width={134} /></h3>
                        <div className="order-detail-support-buttons">
                            <Line width={42} height={42} />
                            <Line width={42} height={42} />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
};
