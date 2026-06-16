/**
 * Footer - Подвал сайта
 *
 * Содержит:
 * - Колонка 1: Связаться с поддержкой, телефон, мессенджеры, адрес, владелец
 * - Колонка 2: Юридическая информация, ссылки, дисклеймер
 */

import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { useCity, useStores, useStore } from '@/hooks';
import { Telegram } from '@/components/icons';
import { PublicOfferModal, PrivacyPolicyModal, CookiePolicyModal, DataProcessingConsentModal, DeliveryPaymentModal } from '@/components/modals';
import waIcon from '/public/images/icons/wa.svg';
import maxIcon from '/public/images/icons/max.svg';

const Footer: React.FC = () => {
    const { selectedCityId, selectedStoreId } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });

    const [isPublicOfferOpen, setIsPublicOfferOpen] = useState(false);
    const [isPrivacyPolicyOpen, setIsPrivacyPolicyOpen] = useState(false);
    const [isCookiePolicyOpen, setIsCookiePolicyOpen] = useState(false);
    const [isDataProcessingConsentOpen, setIsDataProcessingConsentOpen] = useState(false);
    const [isDeliveryPaymentOpen, setIsDeliveryPaymentOpen] = useState(false);

    // Используем выбранный магазин, иначе первый в городе
    const effectiveStoreId = selectedStoreId || (stores.length > 0 ? stores[0].id : null);
    const { store: storeDetail } = useStore(effectiveStoreId);
    const currentStore = stores.find(s => s.id === effectiveStoreId) || (stores.length > 0 ? stores[0] : null);

    // Данные юр. лица для передачи в модалки
    const storeInfo = {
        legalName: storeDetail?.legal_info?.legal_name || null,
        inn: storeDetail?.legal_info?.inn || null,
        ogrn: storeDetail?.legal_info?.ogrn || null,
        email: storeDetail?.email || null,
        phone: storeDetail?.phone || null,
    };

    return (
        <footer className="footer">
            <div className="footer-content">
                <div className="footer-grid">

                    {/* Колонка 1: Поддержка */}
                    <div className="footer-column">
                        <h3 className="footer-heading">Связаться с поддержкой</h3>

                        {currentStore?.phone && (
                            <div className="footer-phone-wrapper">
                                <a
                                    href={`tel:${currentStore.phone.replace(/\D/g, '')}`}
                                    className="footer-phone"
                                >
                                    {currentStore.phone}
                                </a>
                            </div>
                        )}

                        <div className="footer-social-buttons">
                            {currentStore?.social_links?.telegram_chat && (
                                <a
                                    href={currentStore.social_links.telegram_chat}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="footer-social-button"
                                    title="Telegram"
                                >
                                    <Telegram className="footer-social-icon" />
                                </a>
                            )}
                            {currentStore?.social_links?.whatsapp && (
                                <a
                                    href={currentStore.social_links.whatsapp}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="footer-social-button"
                                    title="WhatsApp"
                                >
                                    <img src={waIcon} alt="WhatsApp" className="footer-social-icon" />
                                </a>
                            )}
                            {currentStore?.social_links?.max_chat && (
                                <a
                                    href={currentStore.social_links.max_chat}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="footer-social-button"
                                    title="Max"
                                >
                                    <img src={maxIcon} alt="Max" className="footer-social-icon" />
                                </a>
                            )}
                        </div>

                        {storeDetail && (
                            <div className="footer-owner">
                                <div className="footer-owner-info">
                                    {storeDetail.legal_info?.legal_name && (
                                        <div className="footer-text">{storeDetail.legal_info.legal_name}</div>
                                    )}
                                    {storeDetail.legal_info?.inn && (
                                        <div className="footer-text">ИНН: {storeDetail.legal_info.inn}</div>
                                    )}
                                    {storeDetail.legal_info?.ogrn && (
                                        <div className="footer-text">ОГРН: {storeDetail.legal_info.ogrn}</div>
                                    )}
                                    {storeDetail?.legal_info?.legal_address && (
                                        <div className="footer-text">Юр. адрес: {storeDetail.legal_info.legal_address}</div>

                                    )}
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Колонка 2: Юридическая информация */}
                    <div className="footer-column">
                        <h3 className="footer-heading">Юридическая информация</h3>
                        <ul className="footer-links">
                            <li>
                                <button onClick={() => setIsPrivacyPolicyOpen(true)} className="footer-link footer-link-button">
                                    Политика конфиденциальности
                                </button>
                            </li>
                            <li>
                                <button onClick={() => setIsCookiePolicyOpen(true)} className="footer-link footer-link-button">
                                    Политика Cookies
                                </button>
                            </li>
                            <li>
                                <button onClick={() => setIsDataProcessingConsentOpen(true)} className="footer-link footer-link-button">
                                    Согласие на обработку
                                </button>
                            </li>
                            <li>
                                <button onClick={() => setIsPublicOfferOpen(true)} className="footer-link footer-link-button">
                                    Публичная оферта
                                </button>
                            </li>
                            <li>
                                <button onClick={() => setIsDeliveryPaymentOpen(true)} className="footer-link footer-link-button">
                                    Доставка и оплата
                                </button>
                            </li>
                        </ul>

                        <h3 className="footer-heading">Компания</h3>
                        <ul className="footer-links">
                            <li>
                                <Link to="/blog" className="footer-link">
                                    Блог и полезные статьи
                                </Link>
                            </li>
                        </ul>

                        <div className="footer-disclaimer">
                            Зоны доставки, время доставки, товары и предложения ограничены.
                        </div>
                    </div>
                </div>
            </div>

            {/* Модальное окно публичной оферты */}
            <PublicOfferModal
                isOpen={isPublicOfferOpen}
                onClose={() => setIsPublicOfferOpen(false)}
                storeInfo={storeInfo}
            />

            {/* Модальное окно политики конфиденциальности */}
            <PrivacyPolicyModal
                isOpen={isPrivacyPolicyOpen}
                onClose={() => setIsPrivacyPolicyOpen(false)}
                storeInfo={storeInfo}
            />

            {/* Модальное окно политики Cookies */}
            <CookiePolicyModal
                isOpen={isCookiePolicyOpen}
                onClose={() => setIsCookiePolicyOpen(false)}
                storeInfo={storeInfo}
            />

            {/* Модальное окно согласия на обработку */}
            <DataProcessingConsentModal
                isOpen={isDataProcessingConsentOpen}
                onClose={() => setIsDataProcessingConsentOpen(false)}
                storeInfo={storeInfo}
            />

            {/* Модальное окно доставки и оплаты */}
            <DeliveryPaymentModal
                isOpen={isDeliveryPaymentOpen}
                onClose={() => setIsDeliveryPaymentOpen(false)}
                storeInfo={storeInfo}
            />
        </footer>
    );
};

export default Footer;

