<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Reloadify\Test\Unit\Service\Cart;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use Magento\Quote\Model\QuoteIdMask;
use Magento\Quote\Model\QuoteIdMaskFactory;
use Magento\Quote\Model\ResourceModel\Quote as QuoteResource;
use Magento\Quote\Model\ResourceModel\Quote\QuoteIdMask as QuoteIdMaskResource;
use Magento\Sales\Model\ResourceModel\Order\Collection as OrderCollection;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;
use Magmodules\Reloadify\Api\Config\RepositoryInterface as ConfigRepository;
use Magmodules\Reloadify\Service\Cart\CartCopies;
use Magmodules\Reloadify\Service\Cart\QuoteRestorer;
use Magmodules\Reloadify\Service\Cart\RecoveryToken;
use Magmodules\Reloadify\Test\Unit\Support\CreatesDataModels;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Restoring an abandoned quote into the visitor's session.
 *
 * The visitor gets the quote itself only when it is known to be theirs: a customer's quote for that
 * customer, a guest quote for the session that already holds it. Anyone else opening the link (a guest
 * opening a customer's link, the usual case once the customer is logged out, or a guest quote on
 * another device) gets a new quote with the same items, and the
 * original is closed. Magento's guest cart endpoints refuse a quote with a customer, so handing a
 * guest the customer's own quote leaves the cart page empty.
 */
class QuoteRestorerTest extends TestCase
{
    use CreatesDataModels;

    private RecoveryToken&MockObject $recoveryToken;
    private CartRepositoryInterface&MockObject $quoteRepository;
    private CheckoutSession&MockObject $checkoutSession;
    private OrderCollection&MockObject $orders;
    private QuoteFactory&MockObject $quoteFactory;
    private QuoteIdMaskResource&MockObject $maskResource;
    private AdapterInterface&MockObject $connection;
    /** @var int[] */
    private array $enabledStores = [1];
    private CartCopies&MockObject $cartCopies;
    /** @var int[] */
    private array $relatedIds = [42];
    private QuoteRestorer $restorer;

    protected function setUp(): void
    {
        $this->recoveryToken = $this->createMock(RecoveryToken::class);
        $this->quoteRepository = $this->createMock(CartRepositoryInterface::class);
        $this->checkoutSession = $this->createMock(CheckoutSession::class);
        $this->orders = $this->createMock(OrderCollection::class);
        $this->orders->method('addFieldToFilter')->willReturnSelf();
        $orderCollectionFactory = $this->createStub(OrderCollectionFactory::class);
        $orderCollectionFactory->method('create')->willReturn($this->orders);
        $this->quoteFactory = $this->createMock(QuoteFactory::class);
        $maskFactory = $this->createStub(QuoteIdMaskFactory::class);
        $maskFactory->method('create')->willReturnCallback(fn () => $this->createDataModel(QuoteIdMask::class));
        $this->maskResource = $this->createMock(QuoteIdMaskResource::class);
        $this->connection = $this->createMock(AdapterInterface::class);
        $quoteResource = $this->createStub(QuoteResource::class);
        $quoteResource->method('getConnection')->willReturn($this->connection);
        $quoteResource->method('getMainTable')->willReturn('quote');

        $configRepository = $this->createStub(ConfigRepository::class);
        $configRepository->method('isEnabled')->willReturnCallback(
            fn (?int $storeId = null): bool => in_array($storeId, $this->enabledStores, true)
        );

        $this->cartCopies = $this->createMock(CartCopies::class);
        $this->cartCopies->method('getRelatedIds')->willReturnCallback(fn (): array => $this->relatedIds);

        $this->restorer = new QuoteRestorer(
            $this->recoveryToken,
            $this->quoteRepository,
            $this->checkoutSession,
            $orderCollectionFactory,
            $this->quoteFactory,
            $maskFactory,
            $this->createStub(CustomerRepositoryInterface::class),
            $quoteResource,
            $this->maskResource,
            $configRepository,
            $this->cartCopies
        );
    }

    public function testTheQuoteOfAValidLinkIsLoaded(): void
    {
        $quote = $this->quote(42, null, true);
        $this->recoveryToken->method('read')->with('0:3:q83v')->willReturn(42);
        $this->quoteRepository->expects(self::once())->method('get')->with(self::identicalTo(42))->willReturn($quote);

        self::assertSame($quote, $this->restorer->load('0:3:q83v'));
    }

    public function testAnInvalidLinkIsRefusedBeforeAQuoteIsLoaded(): void
    {
        $this->recoveryToken->method('read')->willReturn(null);
        $this->quoteRepository->expects(self::never())->method('get');

        $this->expectException(NoSuchEntityException::class);
        $this->expectExceptionMessage('The quote does not exist.');
        $this->restorer->load('0:0:q83v');
    }

    /**
     * The quote is of store 1; that the extension is on elsewhere does not matter.
     */
    public function testAQuoteOfAStoreWhereTheExtensionIsOffIsRefusedWithTheSameMessage(): void
    {
        $this->enabledStores = [2];
        $this->recoveryToken->method('read')->willReturn(42);
        $this->quoteRepository->method('get')->willReturn($this->quote(42, null, true));

        $this->expectException(NoSuchEntityException::class);
        $this->expectExceptionMessage('The quote does not exist.');
        $this->restorer->load('0:3:q83v');
    }

    public function testAnUnknownQuoteIsRefusedWithTheSameMessage(): void
    {
        $this->recoveryToken->method('read')->willReturn(404);
        $this->quoteRepository->method('get')
            ->willThrowException(NoSuchEntityException::singleField('cartId', 404));

        $this->expectException(NoSuchEntityException::class);
        $this->expectExceptionMessage('The quote does not exist.');
        $this->restorer->load('0:3:q83v');
    }

    public function testAGuestWhoseSessionHoldsTheQuoteKeepsIt(): void
    {
        $quote = $this->quote(42, null, true);
        $this->checkoutSession->method('getQuoteId')->willReturn('42');
        $this->checkoutSession->expects(self::once())->method('replaceQuote')->with($quote);
        $this->quoteFactory->expects(self::never())->method('create');

        self::assertSame($quote, $this->restorer->restore($quote, 0));
    }

    public function testAGuestOpeningAGuestLinkInAnotherSessionGetsACopyAndTheOriginalIsClosed(): void
    {
        $source = $this->quote(42, null, true);
        $copy = $this->expectCopy($source, 43);
        $this->checkoutSession->method('getQuoteId')->willReturn(null);
        $this->cartCopies->expects(self::once())->method('add')->with(43, 42);
        $this->checkoutSession->expects(self::once())->method('replaceQuote')->with($copy);

        self::assertSame($copy, $this->restorer->restore($source, 0));
        self::assertFalse((bool)$source->getIsActive());
    }

    public function testOpeningTheLinkAgainKeepsTheCopyTheVisitorShopsWith(): void
    {
        $source = $this->quote(42, null, false);
        $copy = $this->quote(43, null, true);
        $this->relatedIds = [42, 43];
        $this->checkoutSession->method('getQuoteId')->willReturn('43');
        $this->quoteRepository->method('get')->with(43)->willReturn($copy);
        $this->quoteFactory->expects(self::never())->method('create');
        $this->connection->expects(self::never())->method('update');
        $this->checkoutSession->expects(self::once())->method('replaceQuote')->with($copy);

        self::assertSame($copy, $this->restorer->restore($source, 0));
    }

    /**
     * @return array<string, array{int|null, bool, int[]}>
     */
    public static function sessionQuotesThatAreNotReused(): array
    {
        return [
            'an unrelated cart' => [null, true, [42]],
            'a closed copy' => [null, false, [42, 43]],
            'a copy of a customer who is no longer logged in' => [7, true, [42, 43]],
        ];
    }

    /**
     * @param int|null $customerId
     * @param bool $active
     * @param int[] $relatedIds
     */
    #[DataProvider('sessionQuotesThatAreNotReused')]
    public function testAnotherCartInTheSessionIsReplacedByANewCopy(
        ?int $customerId,
        bool $active,
        array $relatedIds
    ): void {
        $source = $this->quote(42, null, true);
        $copy = $this->expectCopy($source, 44, [43 => $this->quote(43, $customerId, $active)]);
        $this->relatedIds = $relatedIds;
        $this->checkoutSession->method('getQuoteId')->willReturn('43');

        self::assertSame($copy, $this->restorer->restore($source, 0));
    }

    /**
     * The order belongs to the copy; the link still points to the original.
     */
    public function testAnOrderOfACopyCountsForTheOriginal(): void
    {
        $this->relatedIds = [42, 43];
        $this->orders->expects(self::once())->method('addFieldToFilter')
            ->with('quote_id', ['in' => [42, 43]])->willReturnSelf();
        $this->orders->method('getSize')->willReturn(1);

        self::assertTrue($this->restorer->isQuoteConvertedToOrder(42));
    }

    public function testACustomerGetsTheirOwnQuoteBack(): void
    {
        $quote = $this->quote(42, 7, true);
        $this->checkoutSession->expects(self::once())->method('replaceQuote')->with($quote);
        $this->quoteFactory->expects(self::never())->method('create');

        self::assertSame($quote, $this->restorer->restore($quote, 7));
    }

    public function testAnInactiveQuoteWithoutOrderIsReactivated(): void
    {
        $quote = $this->quote(42, 7, false);
        $this->orders->method('getSize')->willReturn(0);
        $this->connection->expects(self::once())->method('update')
            ->with('quote', ['is_active' => 1], ['entity_id = ?' => 42]);

        $this->restorer->restore($quote, 7);

        self::assertTrue((bool)$quote->getIsActive());
    }

    public function testAQuoteThatBecameAnOrderIsNotReactivated(): void
    {
        $quote = $this->quote(42, 7, false);
        $this->orders->method('getSize')->willReturn(1);
        $this->connection->expects(self::never())->method('update');

        $this->restorer->restore($quote, 7);

        self::assertFalse((bool)$quote->getIsActive());
    }

    public function testAGuestOpeningACustomersLinkGetsANewGuestQuoteAndTheOriginalIsClosed(): void
    {
        $source = $this->quote(42, 7, true);
        $copy = $this->expectCopy($source, 43);
        $this->connection->expects(self::once())->method('update')
            ->with('quote', ['is_active' => 0], ['entity_id = ?' => 42]);
        $this->maskResource->expects(self::once())->method('save')
            ->with(self::callback(static fn (QuoteIdMask $mask): bool => (int)$mask->getData('quote_id') === 43));
        $this->checkoutSession->expects(self::once())->method('replaceQuote')->with($copy);

        self::assertSame($copy, $this->restorer->restore($source, 0));
        self::assertFalse((bool)$source->getIsActive());
    }

    /**
     * @param Quote $source
     * @param int $id
     * @param array<int, Quote> $stored Other quotes the repository knows
     */
    private function expectCopy(Quote $source, int $id, array $stored = []): Quote&MockObject
    {
        $copy = $this->createMock(Quote::class);
        $copy->method('getId')->willReturn($id);
        $copy->expects(self::once())->method('merge')->with($source);
        $copy->expects(self::once())->method('setCustomerIsGuest')->with(true);
        $this->quoteFactory->method('create')->willReturn($copy);
        $this->quoteRepository->expects(self::once())->method('save')->with($copy);
        $this->quoteRepository->method('get')->willReturnCallback(
            static fn (int $quoteId): Quote => ($stored + [$id => $copy])[$quoteId]
        );

        return $copy;
    }

    private function quote(int $id, ?int $customerId, bool $active): Quote
    {
        return $this->createDataModel(Quote::class, [
            'id' => $id,
            'entity_id' => $id,
            'customer_id' => $customerId,
            'is_active' => $active,
            'store_id' => 1,
        ]);
    }
}
