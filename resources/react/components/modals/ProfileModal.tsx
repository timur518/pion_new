/**
 * ProfileModal - Модальное окно профиля пользователя
 * С динамической загрузкой подразделов
 */

import React, { useState, lazy, Suspense, useEffect } from 'react';
import Modal from './Modal';
import { useAuth, useOrders, useAddresses, useCity, useStores, useStore } from '@/hooks';
import { useSettings } from '@/contexts/SettingsContext';
import { LuWallet } from 'react-icons/lu';
import { Telegram } from '@/components/icons';
import { ProfileSectionSkeleton } from './profile-sections';
import { OrderDetailSkeleton, ProfileHomeSkeleton } from './profile-sections/ProfilePopupSkeletons';
import { PublicOfferModal, PrivacyPolicyModal, CookiePolicyModal, DataProcessingConsentModal, DeliveryPaymentModal } from './legal-modals';
import maxIcon from '/public/images/icons/max.svg';
import inprocessIcon from '/public/images/icons/inprocess.svg';
import completedIcon from '/public/images/icons/completed.svg';
import cancelledIcon from '/public/images/icons/cancelled.svg';
import hourglassIcon from '/public/images/icons/hourglass.svg';

// Ленивая загрузка подразделов
const EditProfile = lazy(() => import('./profile-sections/EditProfile'));
const OrdersHistory = lazy(() => import('./profile-sections/OrdersHistory'));
const OrderDetail = lazy(() => import('./profile-sections/OrderDetail'));
const AddAddress = lazy(() => import('./profile-sections/AddAddress'));
const EditAddress = lazy(() => import('./profile-sections/EditAddress'));

type ProfileSection = 'main' | 'edit-profile' | 'orders-history' | 'order-detail' | 'add-address' | 'edit-address';

interface ProfileModalProps {
    isOpen: boolean;
    onClose: () => void;
    initialOrderId?: number | null;
}

const ProfileModal: React.FC<ProfileModalProps> = ({ isOpen, onClose, initialOrderId }) => {
    const { user, logout, getProfile } = useAuth();
    const { settings, loading: settingsLoading, error: settingsError, refetch: refetchSettings } = useSettings();
    const { orders, refetch: refetchOrders, loading: ordersLoading } = useOrders();
    const { addresses, refetch: refetchAddresses, loading: addressesLoading } = useAddresses();

    // Данные магазина для юридических модалок (как в Footer)
    const { selectedCityId, selectedStoreId } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });
    const effectiveStoreId = selectedStoreId || (stores.length > 0 ? stores[0].id : null);
    const { store: storeDetail } = useStore(effectiveStoreId);
    const storeInfo = {
        legalName: storeDetail?.legal_info?.legal_name || null,
        inn: storeDetail?.legal_info?.inn || null,
        ogrn: storeDetail?.legal_info?.ogrn || null,
        email: storeDetail?.email || null,
        phone: storeDetail?.phone || null,
    };

    // Состояние для управления подразделами
    const [currentSection, setCurrentSection] = useState<ProfileSection>('main');
    const [animationDirection, setAnimationDirection] = useState<'forward' | 'back' | null>(null);
    const [selectedOrderId, setSelectedOrderId] = useState<number | null>(null);
    const [selectedAddressId, setSelectedAddressId] = useState<number | null>(null);
    const [isRefreshing, setIsRefreshing] = useState(false);
    const [hasLoadedOnce, setHasLoadedOnce] = useState(false);
    const [bonusDataReady, setBonusDataReady] = useState(false);

    // Состояние для модальных окон юридической информации
    const [isPublicOfferOpen, setIsPublicOfferOpen] = useState(false);
    const [isPrivacyPolicyOpen, setIsPrivacyPolicyOpen] = useState(false);
    const [isCookiePolicyOpen, setIsCookiePolicyOpen] = useState(false);
    const [isDataProcessingConsentOpen, setIsDataProcessingConsentOpen] = useState(false);
    const [isDeliveryPaymentOpen, setIsDeliveryPaymentOpen] = useState(false);

    // Функция для перевода статуса заказа
    const getStatusText = (status: string) => {
        const statusMap: Record<string, string> = {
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

    const getStatusColor = (status: string) => {
        const colorMap: Record<string, string> = {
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

    const getStatusIcon = (status: string) => {
        if (status === 'new') return hourglassIcon;
        if (status === 'completed') return completedIcon;
        if (status === 'cancelled') return cancelledIcon;
        return inprocessIcon;
    };

    const formatOrderDateTime = (dateString: string) => {
        const date = new Date(dateString);
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        return `${day}.${month}.${year} в ${hours}:${minutes}`;
    };

    // Обновление данных при открытии модального окна
    useEffect(() => {
        if (!isOpen) {
            setBonusDataReady(false);
            return;
        }

        let active = true;
        setIsRefreshing(true);
        Promise.all([
            getProfile(),
            refetchSettings(),
            ...(!hasLoadedOnce ? [refetchOrders(), refetchAddresses()] : []),
        ]).then(() => {
            if (active) {
                setHasLoadedOnce(true);
                setBonusDataReady(true);
            }
        }).catch(console.error).finally(() => {
            if (active) setIsRefreshing(false);
        });

        return () => { active = false; };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isOpen]);

    // Предзагрузка компонентов при открытии модального окна
    useEffect(() => {
        if (isOpen) {
            // Предзагружаем компоненты в фоне
            import('./profile-sections/EditProfile');
            import('./profile-sections/OrdersHistory');
            import('./profile-sections/OrderDetail');
            import('./profile-sections/AddAddress');
            import('./profile-sections/EditAddress');
        }
    }, [isOpen]);

    // Автоматический переход к заказу при открытии с initialOrderId
    useEffect(() => {
        if (isOpen && initialOrderId) {
            setSelectedOrderId(initialOrderId);
            setCurrentSection('order-detail');
        }
    }, [isOpen, initialOrderId]);

    const handleLogout = async () => {
        await logout();
        onClose();
    };

    // Навигация между подразделами
    const navigateToSection = (section: ProfileSection, orderId?: number, addressId?: number) => {
        setAnimationDirection('forward');
        if (orderId) {
            setSelectedOrderId(orderId);
        }
        if (addressId) {
            setSelectedAddressId(addressId);
        }
        setCurrentSection(section);

        // Сбрасываем анимацию после её завершения (350ms анимация)
        setTimeout(() => {
            setAnimationDirection(null);
        }, 350);
    };

    const navigateBack = async () => {
        setAnimationDirection('back');
        setCurrentSection('main');
        setSelectedOrderId(null);
        setSelectedAddressId(null);

        // Обновляем данные профиля при возврате
        setIsRefreshing(true);
        try {
            await Promise.all([
                getProfile(),
                refetchOrders(),
                refetchAddresses(),
            ]);
        } catch (error) {
            console.error('Ошибка обновления данных профиля:', error);
        } finally {
            setIsRefreshing(false);
        }

        // Сбрасываем анимацию после её завершения (350ms анимация)
        setTimeout(() => {
            setAnimationDirection(null);
        }, 350);
    };

    // Сброс состояния при закрытии модалки
    const handleClose = () => {
        setCurrentSection('main');
        setAnimationDirection(null);
        setSelectedOrderId(null);
        setSelectedAddressId(null);
        setHasLoadedOnce(false);
        onClose();
    };

    // Получаем последний активный заказ
    const lastActiveOrder = orders.find(order =>
        ['new', 'processing', 'assembling', 'awaiting_delivery', 'delivering'].includes(order.status)
    ) || orders[0];

    // Получаем первое изображение из последнего заказа
    const lastOrderImage = lastActiveOrder?.items?.[0]?.product?.images?.[0]?.url;

    // Определяем класс анимации
    const getAnimationClass = () => {
        if (!animationDirection) return '';
        return animationDirection === 'forward' ? 'slide-left' : 'slide-right';
    };

    // Показываем скелетон только во время обновления данных
    const isLoading = isRefreshing && !hasLoadedOnce;
    const showBonuses = !settingsLoading && !settingsError && settings?.bonus_enabled === true;
    const previewOrder = orders.find(order => order.id === selectedOrderId);
    const bonusBalance = isOpen && bonusDataReady && !isRefreshing && showBonuses
        ? user?.bonuses?.balance
        : undefined;

    const bonusPlural = new Intl.PluralRules('ru-RU').select(bonusBalance ?? 0);
    const bonusUnit = bonusPlural === 'one' ? 'балл' : bonusPlural === 'few' ? 'балла' : 'баллов';

    return (
        <Modal isOpen={isOpen} onClose={handleClose} size="sm" mobileSlideUp={true}>
            <div className={`profile-modal-wrapper ${getAnimationClass()}`}>
                {/* Основной экран профиля */}
                {currentSection === 'main' && (
                    <>
                        {isLoading ? (
                            <ProfileHomeSkeleton showBonuses={showBonuses && user?.bonuses !== undefined} />
                        ) : (
                            <div key="main" className="profile-modal-container hide-scrollbar">
                                {/* 1. Шапка: Имя и крестик */}
                                <div className="profile-modal-header profile-modal-header-profile">
                                    <h2 className="profile-modal-title">{user?.name || 'Пользователь'}</h2>
                                    <button onClick={handleClose} className="profile-modal-close btn-circle-35 bg-white">
                                        <svg width="8" height="8" viewBox="0 0 8 8" fill="none">
                                            <path d="M1 1L7 7M1 7L7 1" stroke="#737373" strokeWidth="1.5" strokeLinecap="round"/>
                                        </svg>
                                    </button>
                                </div>

                                {/* 2. Телефон и редактирование */}
                                <div className="profile-modal-phone-section">
                                    <div className="profile-modal-phone">{user?.phone || 'Не указан'}</div>
                                    <button
                                        onClick={() => navigateToSection('edit-profile')}
                                        className="profile-modal-edit-link"
                                    >
                                        Редактировать профиль
                                    </button>
                                </div>

                        {bonusBalance !== undefined && (
                            <section className="profile-modal-section">
                                <div className="white-block profile-modal-bonus">
                                    <div className="profile-modal-bonus-icon" aria-hidden="true">
                                        <LuWallet size={21} />
                                    </div>
                                    <div className="profile-modal-bonus-content">
                                        <h3 className="profile-modal-section-title">Мои бонусы</h3>
                                        <p className="profile-modal-bonus-balance">
                                            {bonusBalance.toLocaleString('ru-RU')} <span>{bonusUnit}</span>
                                        </p>
                                    </div>
                                </div>
                            </section>
                        )}

                        {/* 3. История заказов */}
                        <div className="profile-modal-section">
                            <div className="profile-modal-orders-wrapper white-block">
                                <h3 className="profile-modal-section-title">История заказов</h3>

                                <div className="profile-modal-orders">
                                    {/* Последний активный заказ */}
                                    {lastActiveOrder && (
                                        <button
                                            onClick={() => navigateToSection('order-detail', lastActiveOrder.id)}
                                            className="profile-modal-order-card"
                                        >
                                            {lastOrderImage && (
                                                <img
                                                    src={lastOrderImage}
                                                    alt="Заказ"
                                                    className="profile-modal-order-image"
                                                />
                                            )}
                                            <div className="profile-modal-order-info">
                                                <div className="profile-modal-order-number">
                                                    Заказ №{lastActiveOrder.order_number}
                                                </div>
                                                <div className="profile-modal-order-date">
                                                    {formatOrderDateTime(lastActiveOrder.created_at)}
                                                </div>
                                                <div className="profile-modal-order-status-row">
                                                    <div
                                                        className="profile-modal-order-status-badge"
                                                        style={{ backgroundColor: getStatusColor(lastActiveOrder.status) }}
                                                    >
                                                        <img
                                                            src={getStatusIcon(lastActiveOrder.status)}
                                                            alt={getStatusText(lastActiveOrder.status)}
                                                            style={{ maxWidth: '10px', height: 'auto' }}
                                                        />
                                                    </div>
                                                    <span className="profile-modal-order-status">
                                                        {getStatusText(lastActiveOrder.status)}
                                                    </span>
                                                </div>
                                            </div>
                                        </button>
                                    )}
                                </div>

                                {/* Кнопка "Посмотреть все заказы" */}
                                <button
                                    onClick={() => navigateToSection('orders-history')}
                                    className="profile-modal-view-all-orders btn-primary"
                                >
                                    <span>Посмотреть все заказы</span>
                                    <svg width="8" height="14" viewBox="0 0 8 14" fill="none">
                                        <path d="M1.5 1L7.5 7L1.5 13" stroke="#ffffff" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        {/* 4. Мои адреса */}
                        <div className="profile-modal-section">
                            <div className="profile-modal-addresses-wrapper white-block">
                                <h3 className="profile-modal-section-title">Мои адреса</h3>

                                {addresses.length > 0 ? (
                                    <div className="profile-modal-addresses">
                                        {[...addresses]
                                            .sort((a, b) => {
                                                // Адрес по умолчанию всегда первый
                                                if (a.is_default && !b.is_default) return -1;
                                                if (!a.is_default && b.is_default) return 1;
                                                // Остальные сортируем от новых к старым
                                                return new Date(b.created_at).getTime() - new Date(a.created_at).getTime();
                                            })
                                            .map(address => (
                                            <button
                                                key={address.id}
                                                onClick={() => navigateToSection('edit-address', undefined, address.id)}
                                                className="profile-modal-address-card"
                                            >
                                                <div className="profile-modal-address-text">
                                                    {address.address}
                                                    {address.apartment && `, кв. ${address.apartment}`}
                                                </div>
                                            </button>
                                        ))}
                                    </div>
                                ) : (
                                    <div className="profile-modal-addresses-empty">
                                        У вас пока нет сохраненных адресов
                                    </div>
                                )}

                                <button
                                    onClick={() => navigateToSection('add-address')}
                                    className="profile-modal-add-address btn-primary"
                                >
                                    Добавить адрес
                                </button>
                            </div>
                        </div>

                        {/* 5. Служба поддержки */}
                        <div className="profile-modal-section">
                            <div className="profile-modal-support-wrapper white-block">
                                <h3 className="profile-modal-section-title">Служба поддержки</h3>

                                <div className="profile-modal-support">
                                    <a href="https://t.me/pionfloostrovskogo" className="profile-modal-support-item">
                                        <div className="profile-modal-support-icon profile-modal-support-icon-telegram">
                                            <Telegram />
                                        </div>
                                        <span className="profile-modal-support-text">Написать в Telegram</span>
                                    </a>

                                    <a href="https://max.ru/u/f9LHodD0cOI8Dgl4uLnAdTAmUk5qWUQOctBvoNIQTQvYm9HWaRP5Q26Ku_E" className="profile-modal-support-item">
                                        <div className="profile-modal-support-icon profile-modal-support-icon-max">
                                            <img src={maxIcon} alt="Max" />
                                        </div>
                                        <span className="profile-modal-support-text">Написать в Max</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        {/* 6. Юридическая информация */}
                        <div className="profile-modal-section">
                            <div className="profile-modal-legal-wrapper white-block">
                                <h3 className="profile-modal-section-title">Юридическая информация</h3>

                                <div className="profile-modal-legal">
                                    <button
                                        onClick={() => setIsPrivacyPolicyOpen(true)}
                                        className="profile-modal-legal-link"
                                    >
                                        Политика конфиденциальности
                                    </button>
                                    <button
                                        onClick={() => setIsCookiePolicyOpen(true)}
                                        className="profile-modal-legal-link"
                                    >
                                        Политика Cookies
                                    </button>
                                    <button
                                        onClick={() => setIsDataProcessingConsentOpen(true)}
                                        className="profile-modal-legal-link"
                                    >
                                        Согласие на обработку
                                    </button>
                                    <button
                                        onClick={() => setIsPublicOfferOpen(true)}
                                        className="profile-modal-legal-link"
                                    >
                                        Публичная оферта
                                    </button>
                                    <button
                                        onClick={() => setIsDeliveryPaymentOpen(true)}
                                        className="profile-modal-legal-link"
                                    >
                                        Доставка и оплата
                                    </button>
                                </div>
                            </div>
                        </div>

                                {/* 7. Выход */}
                                <button onClick={handleLogout} className="profile-modal-logout">
                                    Выйти из аккаунта
                                </button>
                            </div>
                        )}
                    </>
                )}


                {/* Динамические подразделы с ленивой загрузкой */}
                {currentSection === 'edit-profile' && (
                    <Suspense fallback={<div key="skeleton-edit"><ProfileSectionSkeleton /></div>}>
                        <div key="edit-profile">
                            <EditProfile onBack={navigateBack} />
                        </div>
                    </Suspense>
                )}

                {currentSection === 'orders-history' && (
                    <Suspense fallback={<div key="skeleton-orders"><ProfileSectionSkeleton /></div>}>
                        <div key="orders-history">
                            <OrdersHistory
                                onBack={navigateBack}
                                onViewOrder={(orderId) => navigateToSection('order-detail', orderId)}
                            />
                        </div>
                    </Suspense>
                )}

                {currentSection === 'order-detail' && selectedOrderId && (
                    <Suspense fallback={<OrderDetailSkeleton order={previewOrder} showBonuses={showBonuses} />}>
                        <div key={`order-detail-${selectedOrderId}`}>
                            <OrderDetail
                                orderId={selectedOrderId}
                                previewOrder={previewOrder}
                                showBonuses={showBonuses}
                                onBack={navigateBack}
                            />
                        </div>
                    </Suspense>
                )}

                {currentSection === 'add-address' && (
                    <Suspense fallback={<div key="skeleton-address"><ProfileSectionSkeleton /></div>}>
                        <div key="add-address">
                            <AddAddress onBack={navigateBack} />
                        </div>
                    </Suspense>
                )}

                {currentSection === 'edit-address' && selectedAddressId && (
                    <Suspense fallback={<div key="skeleton-edit-address"><ProfileSectionSkeleton /></div>}>
                        <div key={`edit-address-${selectedAddressId}`}>
                            <EditAddress
                                addressId={selectedAddressId}
                                onBack={navigateBack}
                            />
                        </div>
                    </Suspense>
                )}
            </div>

            {/* Модальные окна юридической информации */}
            <PublicOfferModal
                isOpen={isPublicOfferOpen}
                onClose={() => setIsPublicOfferOpen(false)}
                storeInfo={storeInfo}
            />
            <PrivacyPolicyModal
                isOpen={isPrivacyPolicyOpen}
                onClose={() => setIsPrivacyPolicyOpen(false)}
                storeInfo={storeInfo}
            />
            <CookiePolicyModal
                isOpen={isCookiePolicyOpen}
                onClose={() => setIsCookiePolicyOpen(false)}
                storeInfo={storeInfo}
            />
            <DataProcessingConsentModal
                isOpen={isDataProcessingConsentOpen}
                onClose={() => setIsDataProcessingConsentOpen(false)}
                storeInfo={storeInfo}
            />
            <DeliveryPaymentModal
                isOpen={isDeliveryPaymentOpen}
                onClose={() => setIsDeliveryPaymentOpen(false)}
                storeInfo={storeInfo}
            />
        </Modal>
    );
};

export default ProfileModal;

