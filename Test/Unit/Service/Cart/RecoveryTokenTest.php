<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Reloadify\Test\Unit\Service\Cart;

use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\Encryption\Encryptor;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Encryption\KeyValidator;
use Magento\Framework\Math\Random;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magmodules\Reloadify\Api\Config\RepositoryInterface as ConfigRepository;
use Magmodules\Reloadify\Service\Cart\RecoveryToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The encrypted id in a recovery link. The encryptor is Magento's own: the accepted format has to be
 * the one it writes.
 */
class RecoveryTokenTest extends TestCase
{
    private const KEY = '0123456789abcdef0123456789abcdef';
    private const ROTATED_KEY = 'fedcba9876543210fedcba9876543210';
    private const NOW = 1800000000;
    private const THIRTY_DAYS = 2592000;

    public function testACreatedTokenGivesTheQuoteIdBack(): void
    {
        $token = $this->token($this->encryptor(self::KEY));

        // Every token has a fresh nonce; repeating covers the characters base64 can end up with.
        for ($quoteId = 1; $quoteId <= 50; $quoteId++) {
            self::assertSame($quoteId, $token->read($token->create($quoteId)));
        }
    }

    public function testATokenStopsWorkingAfterThirtyDays(): void
    {
        $encryptor = $this->encryptor(self::KEY);
        $created = $this->token($encryptor)->create(42);

        self::assertSame(42, $this->token($encryptor, self::NOW + self::THIRTY_DAYS)->read($created));
        self::assertNull($this->token($encryptor, self::NOW + self::THIRTY_DAYS + 1)->read($created));
    }

    public function testAnUndatedTokenWorksUntilTheRecordedMoment(): void
    {
        $encryptor = $this->encryptor(self::KEY);
        $undated = $encryptor->encrypt('42');

        self::assertSame(42, $this->token($encryptor, self::NOW, self::NOW)->read($undated));
        self::assertNull($this->token($encryptor, self::NOW + 1, self::NOW)->read($undated));
        self::assertNull($this->token($encryptor, self::NOW, 0)->read($undated));
    }

    public function testATokenFromBeforeAndAfterAKeyRotationIsAccepted(): void
    {
        $before = $this->token($this->encryptor(self::KEY))->create(42);
        $rotated = $this->token($this->encryptor(self::KEY . "\n" . self::ROTATED_KEY));

        self::assertSame(42, $rotated->read($before));
        self::assertSame(42, $rotated->read($rotated->create(42)));
    }

    #[DataProvider('valuesOfAnotherFormat')]
    public function testAValueOfAnotherFormatIsRefused(string $value): void
    {
        $encryptor = $this->createMock(EncryptorInterface::class);
        $encryptor->expects(self::never())->method('decrypt');

        self::assertNull($this->token($encryptor)->read($value));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function valuesOfAnotherFormat(): array
    {
        return [
            'empty' => [''],
            'no versions' => ['q83v'],
            'one version' => ['3:q83v'],
            'version 0' => ['0:0:q83v'],
            'version 1' => ['0:1:q83v'],
            'version 2' => ['0:2:q83v'],
            'four parts, version 2' => ['0:2:0123456789abcdef0123456789abcdef:q83v'],
            'four parts, version 3' => ['0:3:0123456789abcdef0123456789abcdef:q83v'],
            'version with leading zero' => ['0:03:q83v'],
            'trailing newline' => ["0:3:q83v\n"],
            'no payload' => ['0:3:'],
        ];
    }

    #[DataProvider('payloadsThatAreNoToken')]
    public function testAPayloadOfAnotherFormatIsRefused(string $payload): void
    {
        $encryptor = $this->encryptor(self::KEY);

        self::assertNull($this->token($encryptor)->read($encryptor->encrypt($payload)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function payloadsThatAreNoToken(): array
    {
        return [
            'empty' => [''],
            'leading digits' => ['42abc'],
            'decimal' => ['42.0'],
            'zero' => ['0'],
            'negative' => ['-42'],
            'too large' => ['99999999999999999999'],
            'empty date' => ['42:'],
            'date that is no timestamp' => ['42:tomorrow'],
            'zero with a date' => ['0:' . self::NOW],
            'more than a date' => ['42:' . self::NOW . ':1'],
        ];
    }

    #[DataProvider('damagedTokens')]
    public function testADamagedTokenIsRefused(string $value): void
    {
        self::assertNull($this->token($this->encryptor(self::KEY))->read($value));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function damagedTokens(): array
    {
        return [
            'shorter than the nonce' => ['0:3:AA=='],
            'incomplete base64' => ['0:3:A='],
            'unknown key version' => ['9:3:AAAA'],
        ];
    }

    public function testAnAlteredTokenIsRefused(): void
    {
        $token = $this->token($this->encryptor(self::KEY));
        [$keyVersion, $cipher, $payload] = explode(':', $token->create(42));
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $bytes = (string)base64_decode($payload);
        $bytes[12] = $bytes[12] ^ "\x01";

        self::assertNull($token->read($keyVersion . ':' . $cipher . ':' . base64_encode($bytes)));
    }

    public function testADecryptionThatFailsWithAnExceptionIsRefused(): void
    {
        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('decrypt')->willThrowException(new \Exception('Not supported cipher version'));

        self::assertNull($this->token($encryptor)->read('0:3:q83v'));
    }

    private function encryptor(string $keys): Encryptor
    {
        $deploymentConfig = $this->createStub(DeploymentConfig::class);
        $deploymentConfig->method('get')->willReturn($keys);

        return new Encryptor(new Random(), $deploymentConfig, new KeyValidator());
    }

    private function token(
        EncryptorInterface $encryptor,
        int $now = self::NOW,
        int $undatedValidUntil = self::NOW
    ): RecoveryToken {
        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn($now);
        $config = $this->createStub(ConfigRepository::class);
        $config->method('getUndatedLinksValidUntil')->willReturn($undatedValidUntil);

        return new RecoveryToken($encryptor, $dateTime, $config);
    }
}
