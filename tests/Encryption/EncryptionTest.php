<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\Encryption;

use PHPUnit\Framework\TestCase;
use Mlangeni\Machinjiri\Services\Airtel\Encryption\Encryption;

class EncryptionTest extends TestCase
{
    public function testBuildSignedHeadersReturnsXKeyAndXSignature(): void
    {
        $payload = json_encode(['amount' => 1000, 'msisdn' => '991234567']);

        $headers = Encryption::buildSignedHeaders($payload);

        $this->assertIsArray($headers);
        $this->assertArrayHasKey('x-key', $headers);
        $this->assertArrayHasKey('x-signature', $headers);
        $this->assertIsString($headers['x-key']);
        $this->assertIsString($headers['x-signature']);
        $this->assertNotEmpty($headers['x-key']);
        $this->assertNotEmpty($headers['x-signature']);
    }

    public function testBuildSignedHeadersProducesDeterministicStructure(): void
    {
        $payload = json_encode(['example' => 'data']);
        $headers = Encryption::buildSignedHeaders($payload);

        $this->assertSame(2, count($headers));
        $this->assertArrayHasKey('x-key', $headers);
        $this->assertArrayHasKey('x-signature', $headers);
    }

    public function testBuildSignedHeadersDifferentPayloadsProduceDifferentSignatures(): void
    {
        $headers1 = Encryption::buildSignedHeaders(json_encode(['a' => 1]));
        $headers2 = Encryption::buildSignedHeaders(json_encode(['b' => 2]));

        $this->assertNotSame($headers1['x-signature'], $headers2['x-signature']);
    }
}
