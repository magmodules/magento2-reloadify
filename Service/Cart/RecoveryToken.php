<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Reloadify\Service\Cart;

use Magento\Framework\Encryption\Encryptor;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magmodules\Reloadify\Api\Config\RepositoryInterface as ConfigRepository;

/**
 * The encrypted id in a cart recovery link: the quote id and the time the link was issued.
 */
class RecoveryToken
{
    /**
     * How long a link works, in seconds: 30 days.
     */
    public const LIFETIME = 30 * 86400;

    /**
     * The format EncryptorInterface::encrypt() writes: <key version>:3:<base64>.
     */
    private const FORMAT = '/\A\d+:' . Encryptor::CIPHER_AEAD_CHACHA20POLY1305
        . ':[A-Za-z0-9+\/]+={0,2}\z/';

    /**
     * <quote id>:<issued at>. Links from before the expiry was added hold the quote id only.
     */
    private const PAYLOAD = '/\A(?<quoteId>[1-9]\d{0,9})(?::(?<issuedAt>\d{1,12}))?\z/';

    /**
     * @param EncryptorInterface $encryptor
     * @param DateTime $dateTime
     * @param ConfigRepository $configRepository
     */
    public function __construct(
        private readonly EncryptorInterface $encryptor,
        private readonly DateTime $dateTime,
        private readonly ConfigRepository $configRepository
    ) {
    }

    /**
     * Create the encrypted id for a link to this quote, valid from now.
     *
     * @param int $quoteId
     * @return string
     */
    public function create(int $quoteId): string
    {
        return $this->encryptor->encrypt($quoteId . ':' . $this->dateTime->gmtTimestamp());
    }

    /**
     * Read the quote id, null when the token was not created by this shop or has expired.
     *
     * Only the format that create() writes is accepted.
     *
     * @param string $token
     * @return int|null
     */
    public function read(string $token): ?int
    {
        if (preg_match(self::FORMAT, $token) !== 1) {
            return null;
        }

        try {
            $payload = $this->encryptor->decrypt($token);
        } catch (\Exception $e) {
            return null;
        }

        if (preg_match(self::PAYLOAD, $payload, $parts) !== 1) {
            return null;
        }

        $validUntil = isset($parts['issuedAt'])
            ? (int)$parts['issuedAt'] + self::LIFETIME
            : $this->configRepository->getUndatedLinksValidUntil();

        return $this->dateTime->gmtTimestamp() <= $validUntil ? (int)$parts['quoteId'] : null;
    }
}
