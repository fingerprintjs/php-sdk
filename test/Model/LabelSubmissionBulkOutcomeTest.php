<?php

namespace Fingerprint\ServerSdk\Test\Model;

use Fingerprint\ServerSdk\Model\LabelSubmissionBulkOutcome;
use Fingerprint\ServerSdk\ObjectSerializer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(LabelSubmissionBulkOutcome::class)]
class LabelSubmissionBulkOutcomeTest extends TestCase
{
    /**
     * Tests that all expected enum cases exist.
     */
    public function testEnumCases(): void
    {
        $cases = LabelSubmissionBulkOutcome::cases();
        $this->assertCount(2, $cases);
        $this->assertContains(LabelSubmissionBulkOutcome::QUEUED, $cases);
        $this->assertContains(LabelSubmissionBulkOutcome::REJECTED, $cases);
    }

    /**
     * Tests that each enum case has the correct backing value.
     */
    public function testEnumBackingValues(): void
    {
        $this->assertEquals('queued', LabelSubmissionBulkOutcome::QUEUED->value);
        $this->assertEquals('rejected', LabelSubmissionBulkOutcome::REJECTED->value);
    }

    /**
     * Tests that valid backing values can be converted to enum instances using from().
     */
    public function testFromValidValue(): void
    {
        $this->assertSame(LabelSubmissionBulkOutcome::QUEUED, LabelSubmissionBulkOutcome::from('queued'));
        $this->assertSame(LabelSubmissionBulkOutcome::REJECTED, LabelSubmissionBulkOutcome::from('rejected'));
    }

    /**
     * Tests that tryFrom() returns null for an invalid backing value.
     */
    public function testTryFromInvalidValue(): void
    {
        $this->assertNull(LabelSubmissionBulkOutcome::tryFrom('invalid'));
    }

    /**
     * Tests that the ObjectSerializer correctly deserializes a string into the enum.
     */
    public function testDeserialization(): void
    {
        $this->assertSame(LabelSubmissionBulkOutcome::QUEUED, ObjectSerializer::deserialize('queued', LabelSubmissionBulkOutcome::class));
        $this->assertSame(LabelSubmissionBulkOutcome::REJECTED, ObjectSerializer::deserialize('rejected', LabelSubmissionBulkOutcome::class));
    }
}
