<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Reloadify\Service\Cart;

use Magento\Quote\Model\ResourceModel\Quote as QuoteResource;

/**
 * Remembers which cart a restored copy was made from.
 *
 * Every copy points to the original cart, also a copy of a copy, so that all of them are found with
 * one lookup. A record goes when Magento removes the original cart or the copy.
 */
class CartCopies
{
    private const TABLE = 'reloadify_cart_copy';

    /**
     * @param QuoteResource $quoteResource
     */
    public function __construct(
        private readonly QuoteResource $quoteResource
    ) {
    }

    /**
     * Record that a cart is a copy of another cart.
     *
     * @param int $copyId
     * @param int $sourceId
     * @return void
     */
    public function add(int $copyId, int $sourceId): void
    {
        $this->quoteResource->getConnection()->insertOnDuplicate(
            $this->quoteResource->getTable(self::TABLE),
            ['quote_id' => $copyId, 'source_quote_id' => $this->getOriginalId($sourceId)],
            ['source_quote_id']
        );
    }

    /**
     * The original cart and all its copies, for any of them. Only the cart itself when it was never copied.
     *
     * @param int $quoteId
     * @return int[]
     */
    public function getRelatedIds(int $quoteId): array
    {
        $originalId = $this->getOriginalId($quoteId);
        $connection = $this->quoteResource->getConnection();
        $select = $connection->select()
            ->from($this->quoteResource->getTable(self::TABLE), ['quote_id'])
            ->where('source_quote_id = ?', $originalId);

        return [$originalId, ...array_map('intval', $connection->fetchCol($select))];
    }

    /**
     * The cart this one was copied from, the cart itself when it is no copy.
     *
     * @param int $quoteId
     * @return int
     */
    private function getOriginalId(int $quoteId): int
    {
        $connection = $this->quoteResource->getConnection();
        $select = $connection->select()
            ->from($this->quoteResource->getTable(self::TABLE), ['source_quote_id'])
            ->where('quote_id = ?', $quoteId);

        return (int)$connection->fetchOne($select) ?: $quoteId;
    }
}
