<?php

namespace Fingerprint\ServerSdk\Test;

use Fingerprint\ServerSdk\Webhook\WebhookVerifier;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Tests for webhook signature verification.
 *
 * @internal
 */
#[CoversClass(WebhookVerifier::class)]
class WebhookVerifierTest extends TestCase
{
    private string $secret = 'secret';
    private string $data = 'data';

    /**
     * Verifies that a valid v1 signature is accepted.
     */
    public function testWithValidSignature(): void
    {
        /** @noinspection SpellCheckingInspection */
        $validHeader = 'v1=1b2c16b75bd2a870c114153ccda5bcfca63314bc722fa160d690de133ccbb9db';
        $result = WebhookVerifier::isValidWebhookSignature($validHeader, $this->data, $this->secret);
        $this->assertTrue($result, 'With valid signature');
    }

    /**
     * Verifies that a non-v1 signature version is rejected.
     */
    public function testWithInvalidHeader(): void
    {
        $result = WebhookVerifier::isValidWebhookSignature('v2=invalid', $this->data, $this->secret);
        $this->assertFalse($result, 'With invalid header');
    }

    /**
     * Verifies that a header without a version prefix is rejected.
     */
    public function testWithHeaderWithoutVersion(): void
    {
        $result = WebhookVerifier::isValidWebhookSignature('invalid', $this->data, $this->secret);
        $this->assertFalse($result, 'With header without version');
    }

    /**
     * Verifies that an empty header is rejected.
     */
    public function testWithEmptyHeader(): void
    {
        $result = WebhookVerifier::isValidWebhookSignature('', $this->data, $this->secret);
        $this->assertFalse($result, 'With empty header');
    }

    /**
     * Verifies that an empty secret never matches, even for a signature computed with an empty secret.
     */
    public function testWithEmptySecret(): void
    {
        /** @noinspection SpellCheckingInspection */
        $validHeader = 'v1=1b2c16b75bd2a870c114153ccda5bcfca63314bc722fa160d690de133ccbb9db';
        $result = WebhookVerifier::isValidWebhookSignature($validHeader, $this->data, '');
        $this->assertFalse($result, 'With empty secret');

        // HMAC-SHA256("data", "")
        /** @noinspection SpellCheckingInspection */
        $emptySecretHeader = 'v1=e528c4d99e6177f5841f712a143b90843299a4aa181a06501422d9ca862bd2a5';
        $result = WebhookVerifier::isValidWebhookSignature($emptySecretHeader, $this->data, '');
        $this->assertFalse($result, 'With signature computed using empty secret');
    }

    /**
     * Verifies that empty data does not match a signature computed with non-empty data.
     */
    public function testWithEmptyData(): void
    {
        /** @noinspection SpellCheckingInspection */
        $validHeader = 'v1=1b2c16b75bd2a870c114153ccda5bcfca63314bc722fa160d690de133ccbb9db';
        $result = WebhookVerifier::isValidWebhookSignature($validHeader, '', $this->secret);
        $this->assertFalse($result, 'With empty data');
    }
}
