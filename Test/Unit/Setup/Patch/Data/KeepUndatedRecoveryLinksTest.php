<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Reloadify\Test\Unit\Setup\Patch\Data;

use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magmodules\Reloadify\Setup\Patch\Data\KeepUndatedRecoveryLinks;
use PHPUnit\Framework\TestCase;

/**
 * Links that are in a customer's mailbox at the time of the update hold no date; they work for
 * thirty more days.
 */
class KeepUndatedRecoveryLinksTest extends TestCase
{
    public function testUndatedLinksWorkForThirtyDaysAfterTheUpdate(): void
    {
        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn(1800000000);
        $writer = $this->createMock(WriterInterface::class);
        $writer->expects(self::once())->method('save')
            ->with('magmodules_reloadify/cart_restore/undated_links_valid_until', '1802592000');

        $patch = new KeepUndatedRecoveryLinks($writer, $dateTime);

        self::assertSame($patch, $patch->apply());
    }
}
