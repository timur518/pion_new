/**
 * ProductModal - Модальное окно с подробной информацией о товаре
 * 2 колонки: слайдер фото | информация
 */

import React, { useState, useEffect } from 'react';
import Modal from './Modal';
import ProductModalSkeleton from './ProductModalSkeleton';
import ProductBonusBadge from '@/components/common/ProductBonusBadge';
import { Product } from '@/api/types';
import { useProductDetail, useCart, useCity, useStores, useStore } from '@/hooks';
import { Close } from '@/components/icons';
import { yandexMetrikaService } from '@/api/services';
import heightIcon from '/public/images/icons/height.svg';
import widthIcon from '/public/images/icons/width.svg';

interface ProductModalProps {
    isOpen: boolean;
    onClose: () => void;
    product: Product | null;
    onAddToCart?: (product: Product, quantity: number) => void;
    onAfterAddToCart?: (product: Product) => void;
}

const ProductModal: React.FC<ProductModalProps> = ({
    isOpen,
    onClose,
    product,
    onAddToCart,
    onAfterAddToCart,
}) => {
    const [quantity, setQuantity] = useState(1);
    const [currentImageIndex, setCurrentImageIndex] = useState(0);
    const [isDragging, setIsDragging] = useState(false);
    const [startX, setStartX] = useState(0);
    const [startY, setStartY] = useState(0);

    const { product: fetchedProduct, loading } = useProductDetail(product?.id || null);
    const productDetail = fetchedProduct?.id === product?.id ? fetchedProduct : null;
    const { addItem } = useCart();
    const { selectedCityId, selectedStoreId } = useCity();
    const { stores } = useStores({ city_id: selectedCityId || undefined });
    const effectiveStoreId = selectedStoreId || (stores.length > 0 ? stores[0].id : null);
    const { store: storeDetail } = useStore(effectiveStoreId);

    // Проверяем, есть ли у product массив images (если он передан как ProductDetail из ProductPage)
    const productImages = (product as any)?.images as Array<{ id: number; image: string; sort_order: number }> | undefined;

    // Сброс состояния при смене товара
    useEffect(() => {
        if (product) {
            setQuantity(1);
            setCurrentImageIndex(0);
        }
    }, [product?.id]);

    // Отправка события "Просмотр товара" в Яндекс Метрику
    useEffect(() => {
        if (isOpen && productDetail) {
            yandexMetrikaService.viewProduct(productDetail);
        }
    }, [isOpen, productDetail]);

    if (!product) return null;

    const detail = productDetail || product;
    const hasDiscount = detail.sale_price && parseFloat(detail.sale_price) < parseFloat(detail.price);
    const discountPercent = hasDiscount
        ? Math.round(((parseFloat(detail.price) - parseFloat(detail.sale_price!)) / parseFloat(detail.price)) * 100)
        : 0;

    const actualPrice = parseFloat(detail.sale_price || detail.price);
    const splitMinAmount = storeDetail?.payment_settings?.yandex_pay_min_amount != null
        ? Number(storeDetail.payment_settings.yandex_pay_min_amount)
        : 0;
    const showSplitBanner = !!(
        storeDetail?.payment_settings?.yandex_pay_enabled &&
        actualPrice >= splitMinAmount
    );
    const splitHalfPrice = Math.ceil(actualPrice / 4);

    const images = productDetail?.images || productImages || (product.image ? [{ id: 0, image: product.image, sort_order: 0 }] : []);
    // Приоритет: тег без пометки "Это повод?", иначе первый попавшийся
    const firstTag = detail.tags?.length > 0
        ? (detail.tags.find(t => !t.is_occasion) ?? detail.tags[0])
        : null;

    const handleAddToCart = () => {
        // Отправка события "Добавление в корзину" в Яндекс Метрику
        yandexMetrikaService.addToCart(detail, quantity);

        if (onAddToCart) {
            onAddToCart(product, quantity);
        } else {
            // Получаем первую категорию для сохранения в корзине
            const category = detail.categories && detail.categories.length > 0
                ? detail.categories[0].name
                : undefined;

            addItem({
                id: product.id,
                name: product.name,
                price: product.sale_price || product.price,
                ...(product.sale_price ? { original_price: product.price } : {}),
                quantity,
                image: images[0]?.image || product.image,
                category: category,
            });
        }
        onClose();
        if (onAfterAddToCart) {
            onAfterAddToCart(detail);
        }
    };

    // Обработчики для drag-to-scroll
    const handleMouseDown = (e: React.MouseEvent) => {
        setIsDragging(true);
        setStartX(e.clientX);
        setStartY(e.clientY);
    };

    const handleMouseMove = (e: React.MouseEvent) => {
        if (!isDragging) return;

        const deltaX = e.clientX - startX;
        const deltaY = e.clientY - startY;

        // Определяем направление свайпа (горизонтальный свайп должен быть больше вертикального)
        if (Math.abs(deltaX) > Math.abs(deltaY) && Math.abs(deltaX) > 50) {
            if (deltaX > 0 && currentImageIndex > 0) {
                // Свайп вправо - предыдущее изображение
                setCurrentImageIndex(currentImageIndex - 1);
                setIsDragging(false);
            } else if (deltaX < 0 && currentImageIndex < images.length - 1) {
                // Свайп влево - следующее изображение
                setCurrentImageIndex(currentImageIndex + 1);
                setIsDragging(false);
            }
        }
    };

    const handleMouseUp = () => {
        setIsDragging(false);
    };

    const handleTouchStart = (e: React.TouchEvent) => {
        setStartX(e.touches[0].clientX);
        setStartY(e.touches[0].clientY);
    };

    const handleTouchMove = (e: React.TouchEvent) => {
        const deltaX = e.touches[0].clientX - startX;
        const deltaY = e.touches[0].clientY - startY;

        // Определяем направление свайпа
        if (Math.abs(deltaX) > Math.abs(deltaY) && Math.abs(deltaX) > 50) {
            if (deltaX > 0 && currentImageIndex > 0) {
                setCurrentImageIndex(currentImageIndex - 1);
            } else if (deltaX < 0 && currentImageIndex < images.length - 1) {
                setCurrentImageIndex(currentImageIndex + 1);
            }
        }
    };

    return (
        <Modal isOpen={isOpen} onClose={onClose} size="full" mobileSlideUp={true}>
            {loading ? (
                <ProductModalSkeleton />
            ) : (
            <div className="product-modal-wrapper">
                {/* Кнопка закрытия (только на мобильных) */}
                <button
                    onClick={onClose}
                    className="product-modal-mobile-close btn-circle-35 bg-white"
                >
                    <Close className="product-modal-close-icon" />
                </button>

                <div className="product-modal-content">
                    {/* Колонка 1: Слайдер фотографий */}
                    <div className="product-modal-slider">
                    <div className="product-modal-slider-wrapper">
                        <div
                            className="product-modal-image-container"
                            onMouseDown={handleMouseDown}
                            onMouseMove={handleMouseMove}
                            onMouseUp={handleMouseUp}
                            onMouseLeave={handleMouseUp}
                            onTouchStart={handleTouchStart}
                            onTouchMove={handleTouchMove}
                            style={{ cursor: isDragging ? 'grabbing' : 'grab' }}
                        >
                            {images.length > 0 ? (
                                <img
                                    src={images[currentImageIndex].image}
                                    alt={detail.name}
                                    className="product-modal-image"
                                />
                            ) : (
                                <div className="product-modal-image-placeholder">🌸</div>
                            )}

                            {/* Бейджи сверху */}
                            <div className="product-modal-badges">
                                {firstTag && (
                                    <div
                                        className="product-modal-tag"
                                        style={{ backgroundColor: firstTag.color }}
                                    >
                                        {firstTag.name}
                                    </div>
                                )}
                                {hasDiscount && (
                                    <div className="product-modal-discount">
                                        -{discountPercent}%
                                    </div>
                                )}
                            </div>

                            {/* Размеры внизу слева */}
                            {(detail.width || detail.height) && (
                                <div className="product-modal-dimensions">
                                    {detail.height && (
                                        <div className="product-modal-dimension-item">
                                            <img src={heightIcon} alt="Высота" className="product-modal-dimension-icon" />
                                            {detail.height} см
                                        </div>
                                    )}
                                    {detail.width && (
                                        <div className="product-modal-dimension-item">
                                            <img src={widthIcon} alt="Ширина" className="product-modal-dimension-icon" />
                                            {detail.width} см
                                        </div>
                                    )}
                                </div>
                            )}

                            {/* Переключатели слайдера внизу справа */}
                            {images.length > 1 && (
                                <div className="product-modal-slider-dots">
                                    {images.map((_, idx) => (
                                        <button
                                            key={idx}
                                            onClick={() => setCurrentImageIndex(idx)}
                                            className={`product-modal-slider-dot ${
                                                idx === currentImageIndex ? 'active' : ''
                                            }`}
                                        />
                                    ))}
                                </div>
                            )}

                            {/* Кнопки навигации стрелками */}
                            {images.length > 1 && (
                                <>
                                    <button
                                        onClick={() => setCurrentImageIndex(Math.max(0, currentImageIndex - 1))}
                                        disabled={currentImageIndex === 0}
                                        className={`product-modal-slider-nav product-modal-slider-nav-prev ${
                                            currentImageIndex === 0 ? 'disabled' : ''
                                        }`}
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
                                        </svg>
                                    </button>

                                    <button
                                        onClick={() => setCurrentImageIndex(Math.min(images.length - 1, currentImageIndex + 1))}
                                        disabled={currentImageIndex === images.length - 1}
                                        className={`product-modal-slider-nav product-modal-slider-nav-next ${
                                            currentImageIndex === images.length - 1 ? 'disabled' : ''
                                        }`}
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                </>
                            )}
                        </div>
                    </div>
                </div>

                {/* Колонка 2: Информация */}
                <div className="product-modal-info">
                    {/* Заголовок и кнопка закрыть */}
                    <div className="product-modal-header">
                        <h2 className="product-modal-title">{detail.name}</h2>
                        <button
                            onClick={onClose}
                            className="product-modal-close btn-circle-35 bg-white"
                        >
                            <Close className="product-modal-close-icon" />
                        </button>
                    </div>

                    {/* Размеры
                    {(detail.width || detail.height) && (
                        <>
                            <div className="product-modal-section">
                                <h3 className="product-modal-section-title">Размеры</h3>
                                <div className="product-modal-sizes">
                                    {detail.height && (
                                        <div className="product-modal-size-item">
                                            <div className="product-modal-size-value">{detail.height} см</div>
                                            <div className="product-modal-size-label">Высота</div>
                                        </div>
                                    )}
                                    {detail.width && (
                                        <div className="product-modal-size-item">
                                            <div className="product-modal-size-value">{detail.width} см</div>
                                            <div className="product-modal-size-label">Ширина</div>
                                        </div>
                                    )}
                                </div>
                            </div>
                            <div className="product-modal-divider" />
                        </>
                    )}
                    */}

                    {/* Состав */}
                    {productDetail?.ingredients && productDetail.ingredients.length > 0 && (
                        <>
                            <div className="product-modal-section">
                                <h3 className="product-modal-section-title">Состав</h3>
                                <ul className="product-modal-ingredients">
                                    {productDetail.ingredients.map((ing) => (
                                        <li key={ing.id} className="product-modal-ingredient">
                                            {ing.name} — {ing.quantity} шт
                                        </li>
                                    ))}
                                </ul>
                            </div>
                            <div className="product-modal-divider" />
                        </>
                    )}

                    {/* Описание */}
                    {productDetail?.description && (
                        <>
                            <div className="product-modal-section">
                                <h3 className="product-modal-section-title">Описание</h3>
                                <div
                                    className="product-modal-description"
                                    dangerouslySetInnerHTML={{ __html: productDetail.description }}
                                />
                            </div>
                            <div className="product-modal-divider" />
                        </>
                    )}

                    {/* Количество и цены */}
                    <div className="product-modal-footer">
                        <div className="product-modal-quantity-price">
                            <div className="product-modal-quantity">
                                <button
                                    onClick={() => setQuantity(Math.max(1, quantity - 1))}
                                    className="product-modal-quantity-btn"
                                >
                                    -
                                </button>
                                <span className="product-modal-quantity-value">{quantity}</span>
                                <button
                                    onClick={() => setQuantity(quantity + 1)}
                                    className="product-modal-quantity-btn"
                                >
                                    +
                                </button>
                            </div>

                            <div className="product-modal-prices">
                                {hasDiscount && (
                                    <div className="product-modal-price-old">
                                        {parseFloat(detail.price).toLocaleString('ru-RU')} ₽
                                    </div>
                                )}
                                <div className="product-modal-current-offer">
                                    <div className="product-modal-price-current">
                                        {actualPrice.toLocaleString('ru-RU')} ₽
                                    </div>
                                    <ProductBonusBadge points={detail.bonus_earned_points} variant="modal" />
                                </div>
                            </div>

                        </div>

                        {showSplitBanner && (
                            <div className="product-modal-split-banner" style={{
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'flex-end',
                                gap: '6px',
                                padding: '0 0 5px 0',
                                fontSize: '13px',
                                color: '#242424',
                                marginTop: '8px',
                            }}>
                                <svg width="17" height="17" viewBox="0 0 17 17" fill="none" xmlns="http://www.w3.org/2000/svg" style={{ flexShrink: 0 }}>
                                    <g clipPath="url(#clip0_pm)"><g clipPath="url(#clip1_pm)">
                                        <mask id="mask0_pm" style={{ maskType: 'alpha' }} maskUnits="userSpaceOnUse" x="-1" y="0" width="15" height="17">
                                            <path fillRule="evenodd" clipRule="evenodd" d="M13.2598 12.808C13.2716 12.813 13.2775 12.8156 13.2773 12.8156C13.272 12.8204 13.2666 12.8253 13.2611 12.8302C13.2782 12.8379 13.2869 12.842 13.2866 12.8423C13.2838 12.8449 13.2809 12.8476 13.2779 12.8503C13.291 12.8563 13.2976 12.8595 13.2973 12.8597C13.292 12.8644 13.2866 12.8693 13.2809 12.8743C13.2862 12.8767 13.2904 12.8787 13.2936 12.8802C13.2988 12.8825 13.3013 12.8837 13.3011 12.8837C13.2969 12.8876 13.2924 12.8917 13.2878 12.8959C13.3073 12.9052 13.3173 12.9101 13.3171 12.9104C13.3131 12.9141 13.3089 12.9179 13.3045 12.9218C13.321 12.9299 13.3294 12.9342 13.3291 12.9344L13.3265 12.9368L13.3251 12.9381L13.3216 12.9413C13.3322 12.9465 13.3376 12.9491 13.3374 12.9491C13.3318 12.9541 13.3256 12.9596 13.319 12.9654C13.3373 12.9747 13.3468 12.9796 13.3465 12.9798L13.3442 12.9819L13.3424 12.9837C13.3407 12.9852 13.3391 12.9867 13.3374 12.9883C13.3551 12.9975 13.3642 13.0023 13.364 13.0025C13.3602 13.0059 13.3562 13.0096 13.3518 13.0135L13.358 13.0167C13.36 13.0178 13.3616 13.0186 13.3629 13.0193C13.3653 13.0206 13.3665 13.0212 13.3664 13.0212L13.3514 13.0349C13.3685 13.0441 13.3773 13.049 13.3771 13.0492L13.3662 13.0587C13.3815 13.0672 13.3894 13.0717 13.3891 13.0719L13.3874 13.0735L13.3807 13.0798C13.3843 13.0818 13.3873 13.0835 13.3898 13.0848C13.3924 13.0863 13.3943 13.0874 13.3956 13.0881C13.3969 13.0889 13.3976 13.0893 13.3975 13.0893L13.3814 13.1037C13.398 13.1134 13.4066 13.1185 13.4064 13.1187L13.3958 13.1281C13.4102 13.1367 13.4176 13.1412 13.4174 13.1414L13.4064 13.1511C13.4121 13.1546 13.4167 13.1574 13.42 13.1595C13.4246 13.1624 13.4269 13.1639 13.4268 13.164L13.4163 13.1733C13.4304 13.182 13.4377 13.1866 13.4376 13.1867L13.4225 13.2003C13.4386 13.2105 13.4469 13.2159 13.4467 13.2161L13.4401 13.2219C13.4516 13.2293 13.4574 13.2333 13.4573 13.2335L13.4451 13.2442C13.4568 13.2519 13.4629 13.256 13.4628 13.2561L13.4546 13.2633C13.4697 13.2735 13.4775 13.2788 13.4774 13.2788L13.4704 13.285C13.4821 13.2931 13.488 13.2973 13.4879 13.2976C13.4848 13.3005 13.4801 13.3047 13.4742 13.3099C13.4887 13.3201 13.4962 13.3254 13.4961 13.3256L13.4827 13.3373C13.4951 13.3462 13.5015 13.3508 13.5014 13.3509L13.4924 13.3588C13.5089 13.3709 13.5175 13.3774 13.5174 13.3776L13.512 13.3823C13.5167 13.3858 13.5202 13.3885 13.5227 13.3904C13.5255 13.3925 13.527 13.3936 13.5269 13.3937L13.5157 13.4039C13.5229 13.4093 13.5279 13.4132 13.5307 13.4155C13.5325 13.4169 13.5334 13.4176 13.5333 13.4176L13.5264 13.4238C13.5399 13.4344 13.5468 13.4401 13.5467 13.4404L13.5377 13.4484C13.5419 13.4518 13.5454 13.4546 13.5482 13.4568C13.5514 13.4594 13.5537 13.4612 13.5549 13.4622C13.5556 13.4628 13.5559 13.4631 13.5559 13.4631C13.5556 13.4632 13.5538 13.4648 13.5507 13.4674C13.5612 13.476 13.5667 13.4804 13.5666 13.4804L13.5544 13.4912C13.5689 13.5034 13.5765 13.5097 13.5764 13.5098L13.5699 13.5156C13.583 13.5267 13.5897 13.5324 13.5897 13.5325L13.5821 13.5392C13.5942 13.5497 13.6004 13.5552 13.6004 13.5552L13.5907 13.5638L13.6067 13.5779L13.5983 13.5853C13.6102 13.5962 13.6164 13.6019 13.6164 13.6019L13.6093 13.6082C13.6168 13.6152 13.622 13.62 13.6247 13.6225C13.6262 13.6239 13.627 13.6246 13.627 13.6246L13.6229 13.6282L13.6431 13.6473L13.6328 13.6564L13.6469 13.67L13.6391 13.6769L13.6565 13.694L13.6486 13.7009L13.6656 13.7181L13.4827 13.8836C11.9249 15.3352 9.85425 16.1085 7.72628 16.0334C5.59832 15.9583 3.58734 15.0409 2.13575 13.4831C0.684156 11.9253 -0.0891464 9.85465 -0.0140417 7.72668C0.0555143 5.75593 0.84747 3.88552 2.20152 2.46686C2.34881 2.309 2.50486 2.15673 2.6697 2.01067L2.67474 2.00643L2.68077 2.00136C2.81518 1.88723 2.95317 1.77793 3.09442 1.67352L3.10516 1.66551C3.19958 1.59447 3.29536 1.5257 3.39242 1.45921C4.83993 0.45955 6.58097 -0.0474973 8.35447 0.0290383C9.01929 0.057729 9.67251 0.167729 10.3008 0.35308C11.0513 0.569687 11.7772 0.897421 12.4523 1.33921C12.9408 1.65592 13.4021 2.03311 13.826 2.47254C13.8268 2.47362 13.8277 2.47489 13.8286 2.47638L13.83 2.4779C13.8314 2.47957 13.8323 2.48214 13.8328 2.48565C13.836 2.49088 13.8395 2.49768 13.8425 2.50641C13.9229 2.65806 13.961 3.48042 8.05617 8.057L12.4023 12.4431C12.9328 12.6604 13.2693 12.7992 13.2676 12.8009C13.265 12.8033 13.2624 12.8056 13.2598 12.808Z" fill="white"/>
                                        </mask>
                                        <g mask="url(#mask0_pm)"><circle cx="8.00961" cy="8.00961" r="8.00961" fill="url(#paint0_pm)"/></g>
                                        <path d="M10.3671 6.21143C9.25774 7.12853 7.80266 8.27657 5.89771 9.69561C7.36747 11.2201 8.94403 12.4536 10.3657 13.1945C11.7874 13.9354 12.9221 14.0875 13.4588 13.603C13.9954 13.1184 13.934 12.001 13.2906 10.5486C12.6952 9.19634 11.666 7.67585 10.3671 6.21143Z" fill="url(#paint1_pm)"/>
                                        <path d="M10.4926 6.10742L9.89187 6.60001C11.0057 7.82 11.9198 9.19044 12.6276 10.6813C13.2486 12.1057 13.2334 12.8204 13.0331 12.9997C12.8329 13.179 11.9686 13.2245 10.5872 12.4946C9.05703 11.63 7.69464 10.533 6.5078 9.23918L5.81897 9.7518L5.96663 9.89587C8.84342 12.8583 11.9559 14.5453 13.3246 13.9316C13.3652 13.9114 13.4209 13.8912 13.4589 13.8685C13.5119 13.8358 13.5619 13.7986 13.6085 13.7574C13.6578 13.7129 13.7028 13.6639 13.7428 13.6109C14.6375 12.4416 13.279 9.29227 10.572 6.2061L10.4926 6.10742Z" fill="#84EEB1"/>
                                    </g></g>
                                    <defs>
                                        <radialGradient id="paint0_pm" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(11.0332 -6.12735) rotate(102.854) scale(43.5627 26.3959)">
                                            <stop offset="0.0429089" stopColor="#0D9B43"/><stop offset="0.171768" stopColor="#48F56D"/><stop offset="0.218373" stopColor="#43EA68"/><stop offset="0.309234" stopColor="#37CB5A"/><stop offset="0.429804" stopColor="#239A44"/><stop offset="0.482217" stopColor="#1F9140"/><stop offset="0.50288" stopColor="#0BA446"/><stop offset="0.73" stopColor="#085625"/><stop offset="0.8" stopColor="#00421C"/>
                                        </radialGradient>
                                        <linearGradient id="paint1_pm" x1="11.0038" y1="19.2431" x2="8.04428" y2="-1.95838" gradientUnits="userSpaceOnUse">
                                            <stop offset="0.1" stopColor="#FF8475"/><stop offset="0.37" stopColor="#E84E43"/><stop offset="0.6" stopColor="#D6261F"/><stop offset="0.79" stopColor="#CC0E08"/><stop offset="0.9" stopColor="#C80500"/>
                                        </linearGradient>
                                        <clipPath id="clip0_pm"><rect width="16.0192" height="16.0192" fill="white"/></clipPath>
                                        <clipPath id="clip1_pm"><rect width="16.0192" height="16.0192" rx="1.29398" fill="white"/></clipPath>
                                    </defs>
                                </svg>
                                <span>{splitHalfPrice.toLocaleString('ru-RU')} ₽ × 4 платежа в Сплит</span>
                            </div>
                        )}

                        <button
                            onClick={handleAddToCart}
                            className="product-modal-add-button"
                        >
                            Добавить в корзину
                        </button>
                    </div>
                </div>


                </div>

                {/* Sticky футер с количеством и кнопкой (только на мобильных) */}
                <div className="product-modal-mobile-footer">
                    <div className="product-modal-quantity-price">
                        <div className="product-modal-quantity">
                            <button
                                onClick={() => setQuantity(Math.max(1, quantity - 1))}
                                className="product-modal-quantity-btn"
                            >
                                -
                            </button>
                            <span className="product-modal-quantity-value">{quantity}</span>
                            <button
                                onClick={() => setQuantity(quantity + 1)}
                                className="product-modal-quantity-btn"
                            >
                                +
                            </button>
                        </div>

                        <div className="product-modal-prices">
                            {hasDiscount && (
                                <div className="product-modal-price-old">
                                    {parseFloat(detail.price).toLocaleString('ru-RU')} ₽
                                </div>
                            )}
                            <div className="product-modal-current-offer">
                                <div className="product-modal-price-current">
                                    {actualPrice.toLocaleString('ru-RU')} ₽
                                </div>
                                <ProductBonusBadge points={detail.bonus_earned_points} variant="modal" />
                            </div>
                        </div>
                    </div>

                    {showSplitBanner && (
                        <div className="product-modal-split-banner" style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'flex-end',
                            gap: '6px',
                            padding: '0 0 5px 0',
                            fontSize: '13px',
                            color: '#242424',
                            marginTop: '8px',
                        }}>
                            <svg width="17" height="17" viewBox="0 0 17 17" fill="none" xmlns="http://www.w3.org/2000/svg" style={{ flexShrink: 0 }}>
                                <g clipPath="url(#clip0_pm_m)"><g clipPath="url(#clip1_pm_m)">
                                    <mask id="mask0_pm_m" style={{ maskType: 'alpha' }} maskUnits="userSpaceOnUse" x="-1" y="0" width="15" height="17">
                                        <path fillRule="evenodd" clipRule="evenodd" d="M13.2598 12.808C13.2716 12.813 13.2775 12.8156 13.2773 12.8156C13.272 12.8204 13.2666 12.8253 13.2611 12.8302C13.2782 12.8379 13.2869 12.842 13.2866 12.8423C13.2838 12.8449 13.2809 12.8476 13.2779 12.8503C13.291 12.8563 13.2976 12.8595 13.2973 12.8597C13.292 12.8644 13.2866 12.8693 13.2809 12.8743C13.2862 12.8767 13.2904 12.8787 13.2936 12.8802C13.2988 12.8825 13.3013 12.8837 13.3011 12.8837C13.2969 12.8876 13.2924 12.8917 13.2878 12.8959C13.3073 12.9052 13.3173 12.9101 13.3171 12.9104C13.3131 12.9141 13.3089 12.9179 13.3045 12.9218C13.321 12.9299 13.3294 12.9342 13.3291 12.9344L13.3265 12.9368L13.3251 12.9381L13.3216 12.9413C13.3322 12.9465 13.3376 12.9491 13.3374 12.9491C13.3318 12.9541 13.3256 12.9596 13.319 12.9654C13.3373 12.9747 13.3468 12.9796 13.3465 12.9798L13.3442 12.9819L13.3424 12.9837C13.3407 12.9852 13.3391 12.9867 13.3374 12.9883C13.3551 12.9975 13.3642 13.0023 13.364 13.0025C13.3602 13.0059 13.3562 13.0096 13.3518 13.0135L13.358 13.0167C13.36 13.0178 13.3616 13.0186 13.3629 13.0193C13.3653 13.0206 13.3665 13.0212 13.3664 13.0212L13.3514 13.0349C13.3685 13.0441 13.3773 13.049 13.3771 13.0492L13.3662 13.0587C13.3815 13.0672 13.3894 13.0717 13.3891 13.0719L13.3874 13.0735L13.3807 13.0798C13.3843 13.0818 13.3873 13.0835 13.3898 13.0848C13.3924 13.0863 13.3943 13.0874 13.3956 13.0881C13.3969 13.0889 13.3976 13.0893 13.3975 13.0893L13.3814 13.1037C13.398 13.1134 13.4066 13.1185 13.4064 13.1187L13.3958 13.1281C13.4102 13.1367 13.4176 13.1412 13.4174 13.1414L13.4064 13.1511C13.4121 13.1546 13.4167 13.1574 13.42 13.1595C13.4246 13.1624 13.4269 13.1639 13.4268 13.164L13.4163 13.1733C13.4304 13.182 13.4377 13.1866 13.4376 13.1867L13.4225 13.2003C13.4386 13.2105 13.4469 13.2159 13.4467 13.2161L13.4401 13.2219C13.4516 13.2293 13.4574 13.2333 13.4573 13.2335L13.4451 13.2442C13.4568 13.2519 13.4629 13.256 13.4628 13.2561L13.4546 13.2633C13.4697 13.2735 13.4775 13.2788 13.4774 13.2788L13.4704 13.285C13.4821 13.2931 13.488 13.2973 13.4879 13.2976C13.4848 13.3005 13.4801 13.3047 13.4742 13.3099C13.4887 13.3201 13.4962 13.3254 13.4961 13.3256L13.4827 13.3373C13.4951 13.3462 13.5015 13.3508 13.5014 13.3509L13.4924 13.3588C13.5089 13.3709 13.5175 13.3774 13.5174 13.3776L13.512 13.3823C13.5167 13.3858 13.5202 13.3885 13.5227 13.3904C13.5255 13.3925 13.527 13.3936 13.5269 13.3937L13.5157 13.4039C13.5229 13.4093 13.5279 13.4132 13.5307 13.4155C13.5325 13.4169 13.5334 13.4176 13.5333 13.4176L13.5264 13.4238C13.5399 13.4344 13.5468 13.4401 13.5467 13.4404L13.5377 13.4484C13.5419 13.4518 13.5454 13.4546 13.5482 13.4568C13.5514 13.4594 13.5537 13.4612 13.5549 13.4622C13.5556 13.4628 13.5559 13.4631 13.5559 13.4631C13.5556 13.4632 13.5538 13.4648 13.5507 13.4674C13.5612 13.476 13.5667 13.4804 13.5666 13.4804L13.5544 13.4912C13.5689 13.5034 13.5765 13.5097 13.5764 13.5098L13.5699 13.5156C13.583 13.5267 13.5897 13.5324 13.5897 13.5325L13.5821 13.5392C13.5942 13.5497 13.6004 13.5552 13.6004 13.5552L13.5907 13.5638L13.6067 13.5779L13.5983 13.5853C13.6102 13.5962 13.6164 13.6019 13.6164 13.6019L13.6093 13.6082C13.6168 13.6152 13.622 13.62 13.6247 13.6225C13.6262 13.6239 13.627 13.6246 13.627 13.6246L13.6229 13.6282L13.6431 13.6473L13.6328 13.6564L13.6469 13.67L13.6391 13.6769L13.6565 13.694L13.6486 13.7009L13.6656 13.7181L13.4827 13.8836C11.9249 15.3352 9.85425 16.1085 7.72628 16.0334C5.59832 15.9583 3.58734 15.0409 2.13575 13.4831C0.684156 11.9253 -0.0891464 9.85465 -0.0140417 7.72668C0.0555143 5.75593 0.84747 3.88552 2.20152 2.46686C2.34881 2.309 2.50486 2.15673 2.6697 2.01067L2.67474 2.00643L2.68077 2.00136C2.81518 1.88723 2.95317 1.77793 3.09442 1.67352L3.10516 1.66551C3.19958 1.59447 3.29536 1.5257 3.39242 1.45921C4.83993 0.45955 6.58097 -0.0474973 8.35447 0.0290383C9.01929 0.057729 9.67251 0.167729 10.3008 0.35308C11.0513 0.569687 11.7772 0.897421 12.4523 1.33921C12.9408 1.65592 13.4021 2.03311 13.826 2.47254C13.8268 2.47362 13.8277 2.47489 13.8286 2.47638L13.83 2.4779C13.8314 2.47957 13.8323 2.48214 13.8328 2.48565C13.836 2.49088 13.8395 2.49768 13.8425 2.50641C13.9229 2.65806 13.961 3.48042 8.05617 8.057L12.4023 12.4431C12.9328 12.6604 13.2693 12.7992 13.2676 12.8009C13.265 12.8033 13.2624 12.8056 13.2598 12.808Z" fill="white"/>
                                    </mask>
                                    <g mask="url(#mask0_pm_m)"><circle cx="8.00961" cy="8.00961" r="8.00961" fill="url(#paint0_pm_m)"/></g>
                                    <path d="M10.3671 6.21143C9.25774 7.12853 7.80266 8.27657 5.89771 9.69561C7.36747 11.2201 8.94403 12.4536 10.3657 13.1945C11.7874 13.9354 12.9221 14.0875 13.4588 13.603C13.9954 13.1184 13.934 12.001 13.2906 10.5486C12.6952 9.19634 11.666 7.67585 10.3671 6.21143Z" fill="url(#paint1_pm_m)"/>
                                    <path d="M10.4926 6.10742L9.89187 6.60001C11.0057 7.82 11.9198 9.19044 12.6276 10.6813C13.2486 12.1057 13.2334 12.8204 13.0331 12.9997C12.8329 13.179 11.9686 13.2245 10.5872 12.4946C9.05703 11.63 7.69464 10.533 6.5078 9.23918L5.81897 9.7518L5.96663 9.89587C8.84342 12.8583 11.9559 14.5453 13.3246 13.9316C13.3652 13.9114 13.4209 13.8912 13.4589 13.8685C13.5119 13.8358 13.5619 13.7986 13.6085 13.7574C13.6578 13.7129 13.7028 13.6639 13.7428 13.6109C14.6375 12.4416 13.279 9.29227 10.572 6.2061L10.4926 6.10742Z" fill="#84EEB1"/>
                                </g></g>
                                <defs>
                                    <radialGradient id="paint0_pm_m" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(11.0332 -6.12735) rotate(102.854) scale(43.5627 26.3959)">
                                        <stop offset="0.0429089" stopColor="#0D9B43"/><stop offset="0.171768" stopColor="#48F56D"/><stop offset="0.218373" stopColor="#43EA68"/><stop offset="0.309234" stopColor="#37CB5A"/><stop offset="0.429804" stopColor="#239A44"/><stop offset="0.482217" stopColor="#1F9140"/><stop offset="0.50288" stopColor="#0BA446"/><stop offset="0.73" stopColor="#085625"/><stop offset="0.8" stopColor="#00421C"/>
                                    </radialGradient>
                                    <linearGradient id="paint1_pm_m" x1="11.0038" y1="19.2431" x2="8.04428" y2="-1.95838" gradientUnits="userSpaceOnUse">
                                        <stop offset="0.1" stopColor="#FF8475"/><stop offset="0.37" stopColor="#E84E43"/><stop offset="0.6" stopColor="#D6261F"/><stop offset="0.79" stopColor="#CC0E08"/><stop offset="0.9" stopColor="#C80500"/>
                                    </linearGradient>
                                    <clipPath id="clip0_pm_m"><rect width="16.0192" height="16.0192" fill="white"/></clipPath>
                                    <clipPath id="clip1_pm_m"><rect width="16.0192" height="16.0192" rx="1.29398" fill="white"/></clipPath>
                                </defs>
                            </svg>
                            <span>{splitHalfPrice.toLocaleString('ru-RU')} ₽ × 4 платежа в Сплит</span>
                        </div>
                    )}

                    <button
                        onClick={handleAddToCart}
                        className="product-modal-add-button"
                    >
                        Добавить в корзину
                    </button>
                </div>
            </div>
            )}
        </Modal>
    );
};

export default ProductModal;

