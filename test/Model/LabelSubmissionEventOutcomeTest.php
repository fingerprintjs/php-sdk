<?php

namespace Fingerprint\ServerSdk\Test\Model;

use Fingerprint\ServerSdk\Model\LabelSubmissionEventOutcome;
use Fingerprint\ServerSdk\ObjectSerializer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(LabelSubmissionEventOutcome::class)]
class LabelSubmissionEventOutcomeTest extends TestCase
{
    /**
     * Tests that all expected enum cases exist.
     */
    public function testEnumCases(): void
    {
        $cases = LabelSubmissionEventOutcome::cases();
        $this->assertCount(3, $cases);
        $this->assertContains(LabelSubmissionEventOutcome::APPLIED, $cases);
        $this->assertContains(LabelSubmissionEventOutcome::UNCHANGED, $cases);
        $this->assertContains(LabelSubmissionEventOutcome::REJECTED, $cases);
    }

    /**
     * Tests that each enum case has the correct backing value.
     */
    public function testEnumBackingValues(): void
    {
        $this->assertEquals('applied', LabelSubmissionEventOutcome::APPLIED->value);
        $this->assertEquals('unchanged', LabelSubmissionEventOutcome::UNCHANGED->value);
        $this->assertEquals('rejected', LabelSubmissionEventOutcome::REJECTED->value);
    }

    /**
     * Tests that valid backing values can be converted to enum instances using from().
     */
    public function testFromValidValue(): void
    {
        $this->assertSame(LabelSubmissionEventOutcome::APPLIED, LabelSubmissionEventOutcome::from('applied'));
        $this->assertSame(LabelSubmissionEventOutcome::UNCHANGED, LabelSubmissionEventOutcome::from('unchanged'));
        $this->assertSame(LabelSubmissionEventOutcome::REJECTED, LabelSubmissionEventOutcome::from('rejected'));
    }

    /**
     * Tests that tryFrom() returns null for an invalid backing value.
     */
    public function testTryFromInvalidValue(): void
    {
        $this->assertNull(LabelSubmissionEventOutcome::tryFrom('invalid'));
    }

    /**
     * Tests that the ObjectSerializer correctly deserializes a string into the enum.
     */
    public function testDeserialization(): void
    {
        $this->assertSame(LabelSubmissionEventOutcome::APPLIED, ObjectSerializer::deserialize('applied', LabelSubmissionEventOutcome::class));
        $this->assertSame(LabelSubmissionEventOutcome::UNCHANGED, ObjectSerializer::deserialize('unchanged', LabelSubmissionEventOutcome::class));
        $this->assertSame(LabelSubmissionEventOutcome::REJECTED, ObjectSerializer::deserialize('rejected', LabelSubmissionEventOutcome::class));
    }
}
