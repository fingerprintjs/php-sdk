<?php

namespace Fingerprint\ServerSdk\Test\Model;

use Fingerprint\ServerSdk\Model\VpnOriginCountryConfidence;
use Fingerprint\ServerSdk\ObjectSerializer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(VpnOriginCountryConfidence::class)]
class VpnOriginCountryConfidenceTest extends TestCase
{
    /**
     * Tests that all expected enum cases exist.
     */
    public function testEnumCases(): void
    {
        $cases = VpnOriginCountryConfidence::cases();
        $this->assertCount(3, $cases);
        $this->assertContains(VpnOriginCountryConfidence::LOW, $cases);
        $this->assertContains(VpnOriginCountryConfidence::MEDIUM, $cases);
        $this->assertContains(VpnOriginCountryConfidence::HIGH, $cases);
    }

    /**
     * Tests that each enum case has the correct backing value.
     */
    public function testEnumBackingValues(): void
    {
        $this->assertEquals('low', VpnOriginCountryConfidence::LOW->value);
        $this->assertEquals('medium', VpnOriginCountryConfidence::MEDIUM->value);
        $this->assertEquals('high', VpnOriginCountryConfidence::HIGH->value);
    }

    /**
     * Tests that valid backing values can be converted to enum instances using from().
     */
    public function testFromValidValue(): void
    {
        $this->assertSame(VpnOriginCountryConfidence::LOW, VpnOriginCountryConfidence::from('low'));
        $this->assertSame(VpnOriginCountryConfidence::MEDIUM, VpnOriginCountryConfidence::from('medium'));
        $this->assertSame(VpnOriginCountryConfidence::HIGH, VpnOriginCountryConfidence::from('high'));
    }

    /**
     * Tests that tryFrom() returns null for an invalid backing value.
     */
    public function testTryFromInvalidValue(): void
    {
        $this->assertNull(VpnOriginCountryConfidence::tryFrom('invalid'));
    }

    /**
     * Tests that the ObjectSerializer correctly deserializes a string into the enum.
     */
    public function testDeserialization(): void
    {
        $deserialized = ObjectSerializer::deserialize('low', VpnOriginCountryConfidence::class);
        $this->assertSame(VpnOriginCountryConfidence::LOW, $deserialized);
    }
}
