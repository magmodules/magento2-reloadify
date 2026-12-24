<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Reloadify\Setup\Patch\Data;

use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magmodules\Reloadify\Api\Config\RepositoryInterface as ConfigRepository;
use Magmodules\Reloadify\Service\Cart\RecoveryToken;

/**
 * Cart recovery links sent before the update hold no issue date. They were issued at the update at
 * the latest, so they keep working for one link lifetime from now.
 */
class KeepUndatedRecoveryLinks implements DataPatchInterface
{
    /**
     * @param WriterInterface $configWriter
     * @param DateTime $dateTime
     */
    public function __construct(
        private readonly WriterInterface $configWriter,
        private readonly DateTime $dateTime
    ) {
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $this->configWriter->save(
            ConfigRepository::XML_PATH_UNDATED_LINKS_VALID_UNTIL,
            (string)($this->dateTime->gmtTimestamp() + RecoveryToken::LIFETIME)
        );

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getAliases()
    {
        return [];
    }
}
