<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Reloadify\Model\WebApi;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\CartInterface;
use Magmodules\Reloadify\Api\WebApi\CartRestoreInterface;
use Magmodules\Reloadify\Service\Cart\QuoteRestorer;

class CartRestoreRepository implements CartRestoreInterface
{
    public function __construct(
        private readonly QuoteRestorer $quoteRestorer,
        private readonly UserContextInterface $userContext,
        private readonly CustomerInterfaceFactory $customerFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function restore(string $encryptedId): CartInterface
    {
        $quote = $this->quoteRestorer->load($encryptedId);

        if (!$quote->getIsActive() && $this->quoteRestorer->isQuoteConvertedToOrder((int)$quote->getId())) {
            throw new LocalizedException(__('An order has already been placed for this quote.'));
        }

        $customerId = $this->getCurrentCustomerId();
        $restored = $this->quoteRestorer->restore($quote, $customerId);

        return $customerId > 0 ? $restored : $this->withoutPersonalData($restored);
    }

    /**
     * The cart without the customer, addresses and note.
     *
     * @param CartInterface $quote
     * @return CartInterface
     */
    private function withoutPersonalData(CartInterface $quote): CartInterface
    {
        return new RestoredCart([
            CartInterface::KEY_ID => $quote->getId(),
            CartInterface::KEY_CREATED_AT => $quote->getCreatedAt(),
            CartInterface::KEY_UPDATED_AT => $quote->getUpdatedAt(),
            CartInterface::KEY_CONVERTED_AT => $quote->getConvertedAt(),
            CartInterface::KEY_IS_ACTIVE => $quote->getIsActive(),
            CartInterface::KEY_IS_VIRTUAL => $quote->getIsVirtual(),
            CartInterface::KEY_ITEMS => $quote->getItems(),
            CartInterface::KEY_ITEMS_COUNT => $quote->getItemsCount(),
            CartInterface::KEY_ITEMS_QTY => $quote->getItemsQty(),
            CartInterface::KEY_CUSTOMER => $this->customerFactory->create(),
            CartInterface::KEY_RESERVED_ORDER_ID => $quote->getReservedOrderId(),
            CartInterface::KEY_ORIG_ORDER_ID => $quote->getOrigOrderId(),
            CartInterface::KEY_CURRENCY => $quote->getCurrency(),
            CartInterface::KEY_CUSTOMER_IS_GUEST => $quote->getCustomerIsGuest(),
            CartInterface::KEY_CUSTOMER_NOTE_NOTIFY => $quote->getCustomerNoteNotify(),
            CartInterface::KEY_CUSTOMER_TAX_CLASS_ID => $quote->getCustomerTaxClassId(),
            CartInterface::KEY_STORE_ID => $quote->getStoreId(),
        ]);
    }

    /**
     * Customer ID behind the current request, 0 for an anonymous or integration caller.
     *
     * @return int
     */
    private function getCurrentCustomerId(): int
    {
        if ($this->userContext->getUserType() === UserContextInterface::USER_TYPE_CUSTOMER) {
            return (int)$this->userContext->getUserId();
        }

        return 0;
    }
}
