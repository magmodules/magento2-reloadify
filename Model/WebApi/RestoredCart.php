<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Reloadify\Model\WebApi;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\AbstractSimpleObject;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Api\Data\CartExtensionInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\CurrencyInterface;

/**
 * A cart that holds only the fields it was given.
 *
 * The quote model is no way to answer with fewer fields: it loads its addresses from the database
 * when they are read, and the Web API reads every getter.
 */
class RestoredCart extends AbstractSimpleObject implements CartInterface
{
    /**
     * @inheritDoc
     */
    public function getId()
    {
        return $this->_get(self::KEY_ID);
    }

    /**
     * @inheritDoc
     */
    public function setId($id)
    {
        return $this->setData(self::KEY_ID, $id);
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt()
    {
        return $this->_get(self::KEY_CREATED_AT);
    }

    /**
     * @inheritDoc
     */
    public function setCreatedAt($createdAt)
    {
        return $this->setData(self::KEY_CREATED_AT, $createdAt);
    }

    /**
     * @inheritDoc
     */
    public function getUpdatedAt()
    {
        return $this->_get(self::KEY_UPDATED_AT);
    }

    /**
     * @inheritDoc
     */
    public function setUpdatedAt($updatedAt)
    {
        return $this->setData(self::KEY_UPDATED_AT, $updatedAt);
    }

    /**
     * @inheritDoc
     */
    public function getConvertedAt()
    {
        return $this->_get(self::KEY_CONVERTED_AT);
    }

    /**
     * @inheritDoc
     */
    public function setConvertedAt($convertedAt)
    {
        return $this->setData(self::KEY_CONVERTED_AT, $convertedAt);
    }

    /**
     * @inheritDoc
     */
    public function getIsActive()
    {
        return $this->_get(self::KEY_IS_ACTIVE);
    }

    /**
     * @inheritDoc
     */
    public function setIsActive($isActive)
    {
        return $this->setData(self::KEY_IS_ACTIVE, $isActive);
    }

    /**
     * @inheritDoc
     */
    public function getIsVirtual()
    {
        return $this->_get(self::KEY_IS_VIRTUAL);
    }

    /**
     * @inheritDoc
     */
    public function getItems()
    {
        return $this->_get(self::KEY_ITEMS);
    }

    /**
     * @inheritDoc
     */
    public function setItems(?array $items = null)
    {
        return $this->setData(self::KEY_ITEMS, $items);
    }

    /**
     * @inheritDoc
     */
    public function getItemsCount()
    {
        return $this->_get(self::KEY_ITEMS_COUNT);
    }

    /**
     * @inheritDoc
     */
    public function setItemsCount($itemsCount)
    {
        return $this->setData(self::KEY_ITEMS_COUNT, $itemsCount);
    }

    /**
     * @inheritDoc
     */
    public function getItemsQty()
    {
        return $this->_get(self::KEY_ITEMS_QTY);
    }

    /**
     * @inheritDoc
     */
    public function setItemsQty($itemQty)
    {
        return $this->setData(self::KEY_ITEMS_QTY, $itemQty);
    }

    /**
     * @inheritDoc
     */
    public function getCustomer()
    {
        return $this->_get(self::KEY_CUSTOMER);
    }

    /**
     * @inheritDoc
     */
    public function setCustomer(?CustomerInterface $customer = null)
    {
        return $this->setData(self::KEY_CUSTOMER, $customer);
    }

    /**
     * @inheritDoc
     */
    public function getBillingAddress()
    {
        return $this->_get(self::KEY_BILLING_ADDRESS);
    }

    /**
     * @inheritDoc
     */
    public function setBillingAddress(?AddressInterface $billingAddress = null)
    {
        return $this->setData(self::KEY_BILLING_ADDRESS, $billingAddress);
    }

    /**
     * @inheritDoc
     */
    public function getReservedOrderId()
    {
        return $this->_get(self::KEY_RESERVED_ORDER_ID);
    }

    /**
     * @inheritDoc
     */
    public function setReservedOrderId($reservedOrderId)
    {
        return $this->setData(self::KEY_RESERVED_ORDER_ID, $reservedOrderId);
    }

    /**
     * @inheritDoc
     */
    public function getOrigOrderId()
    {
        return $this->_get(self::KEY_ORIG_ORDER_ID);
    }

    /**
     * @inheritDoc
     */
    public function setOrigOrderId($origOrderId)
    {
        return $this->setData(self::KEY_ORIG_ORDER_ID, $origOrderId);
    }

    /**
     * @inheritDoc
     */
    public function getCurrency()
    {
        return $this->_get(self::KEY_CURRENCY);
    }

    /**
     * @inheritDoc
     */
    public function setCurrency(?CurrencyInterface $currency = null)
    {
        return $this->setData(self::KEY_CURRENCY, $currency);
    }

    /**
     * @inheritDoc
     */
    public function getCustomerIsGuest()
    {
        return $this->_get(self::KEY_CUSTOMER_IS_GUEST);
    }

    /**
     * @inheritDoc
     */
    public function setCustomerIsGuest($customerIsGuest)
    {
        return $this->setData(self::KEY_CUSTOMER_IS_GUEST, $customerIsGuest);
    }

    /**
     * @inheritDoc
     */
    public function getCustomerNote()
    {
        return $this->_get(self::KEY_CUSTOMER_NOTE);
    }

    /**
     * @inheritDoc
     */
    public function setCustomerNote($customerNote)
    {
        return $this->setData(self::KEY_CUSTOMER_NOTE, $customerNote);
    }

    /**
     * @inheritDoc
     */
    public function getCustomerNoteNotify()
    {
        return $this->_get(self::KEY_CUSTOMER_NOTE_NOTIFY);
    }

    /**
     * @inheritDoc
     */
    public function setCustomerNoteNotify($customerNoteNotify)
    {
        return $this->setData(self::KEY_CUSTOMER_NOTE_NOTIFY, $customerNoteNotify);
    }

    /**
     * @inheritDoc
     */
    public function getCustomerTaxClassId()
    {
        return $this->_get(self::KEY_CUSTOMER_TAX_CLASS_ID);
    }

    /**
     * @inheritDoc
     */
    public function setCustomerTaxClassId($customerTaxClassId)
    {
        return $this->setData(self::KEY_CUSTOMER_TAX_CLASS_ID, $customerTaxClassId);
    }

    /**
     * @inheritDoc
     */
    public function getStoreId()
    {
        return $this->_get(self::KEY_STORE_ID);
    }

    /**
     * @inheritDoc
     */
    public function setStoreId($storeId)
    {
        return $this->setData(self::KEY_STORE_ID, $storeId);
    }

    /**
     * Always empty: the shipping address is an extension attribute.
     *
     * @return CartExtensionInterface|null
     */
    public function getExtensionAttributes()
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function setExtensionAttributes(CartExtensionInterface $extensionAttributes)
    {
        return $this;
    }
}
