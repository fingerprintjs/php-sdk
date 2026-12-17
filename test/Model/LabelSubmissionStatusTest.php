<?php

namespace Fingerprint\ServerSdk\Test\Model;

use Fingerprint\ServerSdk\Model\LabelSubmissionStatus;
use Fingerprint\ServerSdk\ObjectSerializer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(LabelSubmissionStatus::class)]
class LabelSubmissionStatusTest extends TestCase
{
    /**
     * Tests that all expected enum cases exist.
     */
    public function testEnumCases(): void
    {
        $cases = LabelSubmissionStatus::cases();
        $this->assertCount(5, $cases);
        $this->assertContains(LabelSubmissionStatus::QUEUED, $cases);
        $this->assertContains(LabelSubmissionStatus::RUNNING, $cases);
        $this->assertContains(LabelSubmissionStatus::COMPLETED, $cases);
        $this->assertContains(LabelSubmissionStatus::FAILED, $cases);
        $this->assertContains(LabelSubmissionStatus::EXPIRED, $cases);
    }

    /**
     * Tests that each enum case has the correct backing value.
     */
    public function testEnumBackingValues(): void
    {
        $this->assertEquals('queued', LabelSubmissionStatus::QUEUED->value);
        $this->assertEquals('running', LabelSubmissionStatus::RUNNING->value);
        $this->assertEquals('completed', LabelSubmissionStatus::COMPLETED->value);
        $this->assertEquals('failed', LabelSubmissionStatus::FAILED->value);
        $this->assertEquals('expired', LabelSubmissionStatus::EXPIRED->value);
    }

    /**
     * Tests that valid backing values can be converted to enum instances using from().
     */
    public function testFromValidValue(): void
    {
        $this->assertSame(LabelSubmissionStatus::QUEUED, LabelSubmissionStatus::from('queued'));
        $this->assertSame(LabelSubmissionStatus::RUNNING, LabelSubmissionStatus::from('running'));
        $this->assertSame(LabelSubmissionStatus::COMPLETED, LabelSubmissionStatus::from('completed'));
        $this->assertSame(LabelSubmissionStatus::FAILED, LabelSubmissionStatus::from('failed'));
        $this->assertSame(LabelSubmissionStatus::EXPIRED, LabelSubmissionStatus::from('expired'));
    }

    /**
     * Tests that tryFrom() returns null for an invalid backing value.
     */
    public function testTryFromInvalidValue(): void
    {
        $this->assertNull(LabelSubmissionStatus::tryFrom('invalid'));
    }

    /**
     * Tests that the ObjectSerializer correctly deserializes a string into the enum.
     */
    public function testDeserialization(): void
    {
        $this->assertSame(LabelSubmissionStatus::QUEUED, ObjectSerializer::deserialize('queued', LabelSubmissionStatus::class));
        $this->assertSame(LabelSubmissionStatus::RUNNING, ObjectSerializer::deserialize('running', LabelSubmissionStatus::class));
        $this->assertSame(LabelSubmissionStatus::COMPLETED, ObjectSerializer::deserialize('completed', LabelSubmissionStatus::class));
        $this->assertSame(LabelSubmissionStatus::FAILED, ObjectSerializer::deserialize('failed', LabelSubmissionStatus::class));
        $this->assertSame(LabelSubmissionStatus::EXPIRED, ObjectSerializer::deserialize('expired', LabelSubmissionStatus::class));
    }
}
