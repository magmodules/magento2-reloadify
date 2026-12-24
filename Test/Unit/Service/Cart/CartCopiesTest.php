<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Reloadify\Test\Unit\Service\Cart;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Quote\Model\ResourceModel\Quote as QuoteResource;
use Magmodules\Reloadify\Service\Cart\CartCopies;
use PHPUnit\Framework\TestCase;

/**
 * Which cart a restored copy came from. The table is played by an array of copy id => original id.
 */
class CartCopiesTest extends TestCase
{
    /** @var array<int, int> */
    private array $table = [];
    private CartCopies $copies;

    protected function setUp(): void
    {
        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('select')->willReturnCallback(function (): Select {
            $select = $this->createStub(Select::class);
            $select->method('from')->willReturnSelf();
            $select->method('where')->willReturnCallback(
                function (string $condition, int $value) use ($select): Select {
                    $select->method('__toString')->willReturn($condition . $value);
                    return $select;
                }
            );
            return $select;
        });
        $connection->method('fetchOne')->willReturnCallback(
            fn (Select $select) => (string)($this->table[$this->value($select, 'quote_id = ?')] ?? '')
        );
        $connection->method('fetchCol')->willReturnCallback(
            fn (Select $select) => array_map(
                'strval',
                array_keys($this->table, $this->value($select, 'source_quote_id = ?'), true)
            )
        );
        $connection->method('insertOnDuplicate')->willReturnCallback(function (string $table, array $row): int {
            self::assertSame('reloadify_cart_copy', $table);
            $this->table[$row['quote_id']] = $row['source_quote_id'];
            return 1;
        });
        $resource = $this->createStub(QuoteResource::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTable')->willReturnArgument(0);
        $this->copies = new CartCopies($resource);
    }

    public function testACartThatWasNeverCopiedIsOnlyRelatedToItself(): void
    {
        self::assertSame([42], $this->copies->getRelatedIds(42));
    }

    public function testTheOriginalAndItsCopiesFindEachOther(): void
    {
        $this->copies->add(43, 42);
        $this->copies->add(44, 42);

        self::assertSame([42, 43, 44], $this->copies->getRelatedIds(42));
        self::assertSame([42, 43, 44], $this->copies->getRelatedIds(43));
    }

    public function testACopyOfACopyBelongsToTheOriginal(): void
    {
        $this->copies->add(43, 42);
        $this->copies->add(44, 43);

        self::assertSame([43 => 42, 44 => 42], $this->table);
        self::assertSame([42, 43, 44], $this->copies->getRelatedIds(42));
    }

    private function value(Select $select, string $condition): int
    {
        $query = (string)$select;
        self::assertStringStartsWith($condition, $query);

        return (int)substr($query, strlen($condition));
    }
}
