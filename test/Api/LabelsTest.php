<?php

namespace Fingerprint\ServerSdk\Test\Api;

use Fingerprint\ServerSdk\Api\FingerprintApi;
use Fingerprint\ServerSdk\ApiException;
use Fingerprint\ServerSdk\Model\ErrorCode;
use Fingerprint\ServerSdk\Model\LabelSubmissionEventOutcome;
use Fingerprint\ServerSdk\Model\LabelSubmissionEventRequest;
use Fingerprint\ServerSdk\Model\LabelSubmissionEventResult;
use Fingerprint\ServerSdk\Model\LabelSubmissionLabel;
use Fingerprint\ServerSdk\Model\LabelSubmissionRejectedError;
use Fingerprint\ServerSdk\Test\MockHelper;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\RequestInterface;

/**
 * Tests for `/labels`.
 *
 * @internal
 */
#[CoversClass(FingerprintApi::class)]
class LabelsTest extends ApiTestCase
{
    /** @noinspection SpellCheckingInspection */
    private const EVENT_ID = '1735401600000.AbCdEf';

    /**
     * Verifies submitEventFraudLabels sends the request body as JSON and deserializes the result.
     */
    public function testSubmitEventFraudLabels(): void
    {
        $this->mockHandler->append(function (RequestInterface $request) {
            $this->assertSame('POST', $request->getMethod());
            $this->assertSame('/v4/labels', $request->getUri()->getPath());
            $this->assertJsonStringEqualsJsonString(
                MockHelper::getMockFileContents('labels', 'labels.json'),
                (string) $request->getBody()
            );

            return MockHelper::getMockResponse(MockHelper::OPERATION_SUBMIT_EVENT_FRAUD_LABELS);
        });

        $result = $this->api->submitEventFraudLabels($this->createRequest());

        $this->assertInstanceOf(LabelSubmissionEventResult::class, $result);
        /* @noinspection SpellCheckingInspection */
        $this->assertSame('1786370416667.4gsLK5', $result->getSourceId());
        $this->assertSame('server_api', $result->getSourceType());
        $this->assertSame(self::EVENT_ID, $result->getEventId());
        $this->assertSame(LabelSubmissionEventOutcome::APPLIED, $result->getStatus());
    }

    /**
     * Verifies submitEventFraudLabelsAsync resolves to the deserialized result.
     */
    public function testSubmitEventFraudLabelsAsync(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_SUBMIT_EVENT_FRAUD_LABELS));

        $result = $this->api->submitEventFraudLabelsAsync($this->createRequest())->wait();

        $this->assertInstanceOf(LabelSubmissionEventResult::class, $result);
        $this->assertSame(LabelSubmissionEventOutcome::APPLIED, $result->getStatus());
    }

    /**
     * Verifies a 422 response throws an ApiException holding a LabelSubmissionRejectedError, with errors keyed by event ID.
     */
    public function testSubmitEventFraudLabels422Rejected(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_SUBMIT_EVENT_FRAUD_LABELS_REJECTED));

        try {
            $this->api->submitEventFraudLabels($this->createRequest());
            $this->fail('Expected ApiException was not thrown');
        } catch (ApiException $e) {
            $this->assertSame(422, $e->getCode());
            $this->assertInstanceOf(LabelSubmissionRejectedError::class, $e->getErrorDetails());

            /** @var LabelSubmissionRejectedError $rejected */
            $rejected = $e->getErrorDetails();
            $this->assertSame(ErrorCode::LABEL_SUBMISSION_REJECTED, $rejected->getError()->getCode());
            $this->assertSame("the event can't be labeled, nothing was stored", $rejected->getError()->getMessage());
            /* @noinspection SpellCheckingInspection */
            $this->assertSame('1786370416667.4gsLK5', $rejected->getSourceId());

            $errors = $rejected->getLabelSubmissionErrors();
            $this->assertSame([self::EVENT_ID], array_keys($errors));
            $this->assertCount(1, $errors[self::EVENT_ID]);
            $this->assertSame('event_too_old', $errors[self::EVENT_ID][0]->getCode());
            $this->assertSame('event is older than 30 days', $errors[self::EVENT_ID][0]->getMessage());
        }
    }

    public function testSubmitEventFraudLabels400RequestBodyInvalid(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_400_REQUEST_BODY_INVALID));

        $this->assertErrorResponse(
            fn () => $this->api->submitEventFraudLabels($this->createRequest()),
            400,
            ErrorCode::REQUEST_CANNOT_BE_PARSED,
            'request body is not valid'
        );
    }

    public function testSubmitEventFraudLabels403SecretApiKeyRequired(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_REQUIRED));

        $this->assertErrorResponse(
            fn () => $this->api->submitEventFraudLabels($this->createRequest()),
            403,
            ErrorCode::SECRET_API_KEY_REQUIRED,
            'secret API key in header is missing or empty'
        );
    }

    public function testSubmitEventFraudLabels413PayloadTooLarge(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_413_PAYLOAD_TOO_LARGE));

        $this->assertErrorResponse(
            fn () => $this->api->submitEventFraudLabels($this->createRequest()),
            413,
            ErrorCode::PAYLOAD_TOO_LARGE,
            'payload too large'
        );
    }

    public function testSubmitEventFraudLabels429TooManyRequests(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_429_TOO_MANY_REQUESTS));

        $this->assertErrorResponse(
            fn () => $this->api->submitEventFraudLabels($this->createRequest()),
            429,
            ErrorCode::TOO_MANY_REQUESTS,
            'too many requests'
        );
    }

    public function testSubmitEventFraudLabels503ServiceUnavailable(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_503_SERVICE_UNAVAILABLE));

        $this->assertErrorResponse(
            fn () => $this->api->submitEventFraudLabels($this->createRequest()),
            503,
            ErrorCode::SERVICE_UNAVAILABLE,
            'service temporarily unavailable'
        );
    }

    /**
     * Builds the request matching the `labels/labels.json` example.
     */
    private function createRequest(): LabelSubmissionEventRequest
    {
        return new LabelSubmissionEventRequest([
            'event_id' => self::EVENT_ID,
            'labels' => [
                new LabelSubmissionLabel(['label' => 'non_fraud', 'state' => false]),
                new LabelSubmissionLabel(['label' => 'fake_account', 'state' => true]),
            ],
        ]);
    }
}
