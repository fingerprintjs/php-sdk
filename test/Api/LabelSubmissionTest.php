<?php

namespace Fingerprint\ServerSdk\Test\Api;

use Fingerprint\ServerSdk\Api\FingerprintApi;
use Fingerprint\ServerSdk\Model\ErrorCode;
use Fingerprint\ServerSdk\Model\LabelSubmission;
use Fingerprint\ServerSdk\Model\LabelSubmissionStatus;
use Fingerprint\ServerSdk\Test\MockHelper;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\RequestInterface;

/**
 * Tests for `/label-submissions/{source_id}`.
 *
 * @internal
 */
#[CoversClass(FingerprintApi::class)]
class LabelSubmissionTest extends ApiTestCase
{
    /** @noinspection SpellCheckingInspection */
    private const SOURCE_ID = '1786370416667.4gsLK5';

    /**
     * Verifies getLabelSubmission requests the submission by ID and deserializes every field.
     */
    public function testGetLabelSubmission(): void
    {
        $this->mockHandler->append(function (RequestInterface $request) {
            $this->assertSame('GET', $request->getMethod());
            $this->assertSame('/v4/label-submissions/'.self::SOURCE_ID, $request->getUri()->getPath());

            return MockHelper::getMockResponse(MockHelper::OPERATION_GET_LABEL_SUBMISSION);
        });

        $submission = $this->api->getLabelSubmission(self::SOURCE_ID);

        $this->assertInstanceOf(LabelSubmission::class, $submission);
        $this->assertSame(self::SOURCE_ID, $submission->getSourceId());
        $this->assertSame('api_csv', $submission->getSourceType());
        $this->assertSame('fraud-labels-2026-08-31.csv', $submission->getSourceContext());
        $this->assertEquals(new \DateTime('2026-08-31T09:12:44+00:00'), $submission->getSubmittedAt());
        $this->assertSame(LabelSubmissionStatus::COMPLETED, $submission->getStatus());
        $this->assertSame(2, $submission->getTotalApplied());
        $this->assertSame(1, $submission->getTotalUnchanged());
        $this->assertSame(1, $submission->getTotalRejected());
        $this->assertSame(2, $submission->getTotalUnprocessable());

        $errors = $submission->getErrors();
        /* @noinspection SpellCheckingInspection */
        $this->assertSame(['1786370416000.Zx9Qw2', '1786370412345.Pk3Ld8'], array_keys($errors));
        /* @noinspection SpellCheckingInspection */
        $this->assertSame('unknown_event_id', $errors['1786370416000.Zx9Qw2'][0]->getCode());
        /* @noinspection SpellCheckingInspection */
        $this->assertSame('row 3: event is older than 180 days', $errors['1786370412345.Pk3Ld8'][0]->getMessage());

        $submissionErrors = $submission->getSubmissionErrors();
        $this->assertCount(1, $submissionErrors);
        $this->assertSame('unreadable_row', $submissionErrors[0]->getCode());
        $this->assertSame('row 5: bare " in non-quoted field', $submissionErrors[0]->getMessage());
    }

    /**
     * Verifies getLabelSubmissionAsync resolves to the deserialized submission.
     */
    public function testGetLabelSubmissionAsync(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_GET_LABEL_SUBMISSION));

        $submission = $this->api->getLabelSubmissionAsync(self::SOURCE_ID)->wait();

        $this->assertInstanceOf(LabelSubmission::class, $submission);
        $this->assertSame(self::SOURCE_ID, $submission->getSourceId());
    }

    public function testGetLabelSubmission403SecretApiKeyNotFound(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_NOT_FOUND));

        $this->assertErrorResponse(
            fn () => $this->api->getLabelSubmission(self::SOURCE_ID),
            403,
            ErrorCode::SECRET_API_KEY_NOT_FOUND,
            'no fingerprint workspace found for specified secret API key'
        );
    }

    public function testGetLabelSubmission404LabelSubmissionNotFound(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_404_LABEL_SUBMISSION_NOT_FOUND));

        $this->assertErrorResponse(
            fn () => $this->api->getLabelSubmission(self::SOURCE_ID),
            404,
            ErrorCode::LABEL_SUBMISSION_NOT_FOUND,
            'label submission not found'
        );
    }

    public function testGetLabelSubmission429TooManyRequests(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_429_TOO_MANY_REQUESTS));

        $this->assertErrorResponse(
            fn () => $this->api->getLabelSubmission(self::SOURCE_ID),
            429,
            ErrorCode::TOO_MANY_REQUESTS,
            'too many requests'
        );
    }
}
