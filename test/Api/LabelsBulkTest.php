<?php

namespace Fingerprint\ServerSdk\Test\Api;

use Fingerprint\ServerSdk\Api\FingerprintApi;
use Fingerprint\ServerSdk\ApiException;
use Fingerprint\ServerSdk\Model\ErrorCode;
use Fingerprint\ServerSdk\Model\LabelSubmissionBulkEvent;
use Fingerprint\ServerSdk\Model\LabelSubmissionBulkOutcome;
use Fingerprint\ServerSdk\Model\LabelSubmissionBulkRequest;
use Fingerprint\ServerSdk\Model\LabelSubmissionBulkResult;
use Fingerprint\ServerSdk\Model\LabelSubmissionLabel;
use Fingerprint\ServerSdk\Model\LabelSubmissionRejectedError;
use Fingerprint\ServerSdk\Test\MockHelper;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\RequestInterface;

/**
 * Tests for `/labels/bulk`.
 *
 * @internal
 */
#[CoversClass(FingerprintApi::class)]
class LabelsBulkTest extends ApiTestCase
{
    /**
     * Verifies submitBulkFraudLabels sends the request body as JSON and deserializes the 202 result.
     */
    public function testSubmitBulkFraudLabels(): void
    {
        $this->mockHandler->append(function (RequestInterface $request) {
            $this->assertSame('POST', $request->getMethod());
            $this->assertSame('/v4/labels/bulk', $request->getUri()->getPath());
            $this->assertJsonStringEqualsJsonString(
                MockHelper::getMockFileContents('labels', 'bulk.json'),
                (string) $request->getBody()
            );

            return MockHelper::getMockResponse(MockHelper::OPERATION_SUBMIT_BULK_FRAUD_LABELS);
        });

        $result = $this->api->submitBulkFraudLabels($this->createRequest());

        $this->assertInstanceOf(LabelSubmissionBulkResult::class, $result);
        /* @noinspection SpellCheckingInspection */
        $this->assertSame('1786370416667.4gsLK5', $result->getSourceId());
        $this->assertSame('server_api', $result->getSourceType());
        $this->assertSame(LabelSubmissionBulkOutcome::QUEUED, $result->getStatus());
        $this->assertNull($result->getErrors());
    }

    /**
     * Verifies submitBulkFraudLabelsAsync resolves to the deserialized result.
     */
    public function testSubmitBulkFraudLabelsAsync(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_SUBMIT_BULK_FRAUD_LABELS));

        $result = $this->api->submitBulkFraudLabelsAsync($this->createRequest())->wait();

        $this->assertInstanceOf(LabelSubmissionBulkResult::class, $result);
        $this->assertSame(LabelSubmissionBulkOutcome::QUEUED, $result->getStatus());
    }

    /**
     * Verifies a 422 response throws an ApiException holding a LabelSubmissionRejectedError, with errors keyed by event ID.
     */
    public function testSubmitBulkFraudLabels422Rejected(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_SUBMIT_BULK_FRAUD_LABELS_REJECTED));

        try {
            $this->api->submitBulkFraudLabels($this->createRequest());
            $this->fail('Expected ApiException was not thrown');
        } catch (ApiException $e) {
            $this->assertSame(422, $e->getCode());
            $this->assertInstanceOf(LabelSubmissionRejectedError::class, $e->getErrorDetails());

            /** @var LabelSubmissionRejectedError $rejected */
            $rejected = $e->getErrorDetails();
            $this->assertSame(ErrorCode::LABEL_SUBMISSION_REJECTED, $rejected->getError()->getCode());
            $this->assertSame("the batch contains events that can't be labeled, nothing was queued", $rejected->getError()->getMessage());
            /* @noinspection SpellCheckingInspection */
            $this->assertSame('1786370416667.4gsLK5', $rejected->getSourceId());

            $errors = $rejected->getLabelSubmissionErrors();
            /* @noinspection SpellCheckingInspection */
            $this->assertSame(['1735401600000.AbCdEf', '1786370410000.Zq8RtY'], array_keys($errors));
            /* @noinspection SpellCheckingInspection */
            $tooOld = $errors['1735401600000.AbCdEf'];
            $this->assertCount(1, $tooOld);
            $this->assertSame('event_too_old', $tooOld[0]->getCode());
            $this->assertSame('event is older than 180 days', $tooOld[0]->getMessage());
            /* @noinspection SpellCheckingInspection */
            $this->assertSame('duplicate_event_id', $errors['1786370410000.Zq8RtY'][0]->getCode());
        }
    }

    public function testSubmitBulkFraudLabels400RequestBodyInvalid(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_400_REQUEST_BODY_INVALID));

        $this->assertErrorResponse(
            fn () => $this->api->submitBulkFraudLabels($this->createRequest()),
            400,
            ErrorCode::REQUEST_CANNOT_BE_PARSED,
            'request body is not valid'
        );
    }

    public function testSubmitBulkFraudLabels403SecretApiKeyNotFound(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_NOT_FOUND));

        $this->assertErrorResponse(
            fn () => $this->api->submitBulkFraudLabels($this->createRequest()),
            403,
            ErrorCode::SECRET_API_KEY_NOT_FOUND,
            'no fingerprint workspace found for specified secret API key'
        );
    }

    public function testSubmitBulkFraudLabels413PayloadTooLarge(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_413_PAYLOAD_TOO_LARGE));

        $this->assertErrorResponse(
            fn () => $this->api->submitBulkFraudLabels($this->createRequest()),
            413,
            ErrorCode::PAYLOAD_TOO_LARGE,
            'payload too large'
        );
    }

    public function testSubmitBulkFraudLabels429TooManyRequests(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_429_TOO_MANY_REQUESTS));

        $this->assertErrorResponse(
            fn () => $this->api->submitBulkFraudLabels($this->createRequest()),
            429,
            ErrorCode::TOO_MANY_REQUESTS,
            'too many requests'
        );
    }

    public function testSubmitBulkFraudLabels500InternalServerError(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_500_INTERNAL_SERVER_ERROR));

        $this->assertErrorResponse(
            fn () => $this->api->submitBulkFraudLabels($this->createRequest()),
            500,
            ErrorCode::FAILED,
            'internal server error'
        );
    }

    /**
     * Builds the request matching the `labels/bulk.json` example.
     */
    private function createRequest(): LabelSubmissionBulkRequest
    {
        /* @noinspection SpellCheckingInspection */
        return new LabelSubmissionBulkRequest([
            'events' => [
                new LabelSubmissionBulkEvent([
                    'event_id' => '1735401600000.AbCdEf',
                    'labels' => [
                        new LabelSubmissionLabel(['label' => 'non_fraud', 'state' => false]),
                        new LabelSubmissionLabel(['label' => 'fake_account', 'state' => true]),
                    ],
                ]),
                new LabelSubmissionBulkEvent([
                    'event_id' => '1735401600000.gHiJkL',
                    'labels' => [
                        new LabelSubmissionLabel(['label' => 'non_fraud', 'state' => true]),
                    ],
                ]),
            ],
        ]);
    }
}
