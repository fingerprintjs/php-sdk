<?php

namespace Fingerprint\ServerSdk\Test\Api;

use Fingerprint\ServerSdk\Api\FingerprintApi;
use Fingerprint\ServerSdk\Model\ErrorCode;
use Fingerprint\ServerSdk\Model\LabelSubmissionUploadDestination;
use Fingerprint\ServerSdk\Model\LabelSubmissionUploadRequest;
use Fingerprint\ServerSdk\Test\MockHelper;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\RequestInterface;

/**
 * Tests for `/labels/upload`.
 *
 * @internal
 */
#[CoversClass(FingerprintApi::class)]
class LabelsUploadTest extends ApiTestCase
{
    /**
     * Verifies startFraudLabelsUpload sends the file name and deserializes the upload destination.
     */
    public function testStartFraudLabelsUpload(): void
    {
        $this->mockHandler->append(function (RequestInterface $request) {
            $this->assertSame('POST', $request->getMethod());
            $this->assertSame('/v4/labels/upload', $request->getUri()->getPath());
            $this->assertJsonStringEqualsJsonString(
                MockHelper::getMockFileContents('labels', 'upload.json'),
                (string) $request->getBody()
            );

            return MockHelper::getMockResponse(MockHelper::OPERATION_START_FRAUD_LABELS_UPLOAD);
        });

        $destination = $this->api->startFraudLabelsUpload($this->createRequest());

        $this->assertInstanceOf(LabelSubmissionUploadDestination::class, $destination);
        /* @noinspection SpellCheckingInspection */
        $this->assertSame('1788461189161.aUfIb0', $destination->getSourceId());
        $this->assertSame('api_csv', $destination->getSourceType());
        /* @noinspection SpellCheckingInspection */
        $this->assertSame(
            'https://fraud-labels-ingest.s3.amazonaws.com/uploads/sub_1234/1788461189161.aUfIb0?X-Amz-Algorithm=AWS4-HMAC-SHA256&X-Amz-Expires=1800',
            $destination->getUploadUrl()
        );
        $this->assertSame([
            'Content-Type' => ['text/csv'],
            'Host' => ['fraud-labels-ingest.s3.amazonaws.com'],
            'If-None-Match' => ['*'],
        ], $destination->getUploadHeaders());
    }

    /**
     * Verifies startFraudLabelsUploadAsync resolves to the deserialized upload destination.
     */
    public function testStartFraudLabelsUploadAsync(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_START_FRAUD_LABELS_UPLOAD));

        $destination = $this->api->startFraudLabelsUploadAsync($this->createRequest())->wait();

        $this->assertInstanceOf(LabelSubmissionUploadDestination::class, $destination);
        $this->assertSame(['*'], $destination->getUploadHeaders()['If-None-Match']);
    }

    public function testStartFraudLabelsUpload400RequestBodyInvalid(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_400_REQUEST_BODY_INVALID));

        $this->assertErrorResponse(
            fn () => $this->api->startFraudLabelsUpload($this->createRequest()),
            400,
            ErrorCode::REQUEST_CANNOT_BE_PARSED,
            'request body is not valid'
        );
    }

    public function testStartFraudLabelsUpload403SecretApiKeyRequired(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_REQUIRED));

        $this->assertErrorResponse(
            fn () => $this->api->startFraudLabelsUpload($this->createRequest()),
            403,
            ErrorCode::SECRET_API_KEY_REQUIRED,
            'secret API key in header is missing or empty'
        );
    }

    public function testStartFraudLabelsUpload413PayloadTooLarge(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_413_PAYLOAD_TOO_LARGE));

        $this->assertErrorResponse(
            fn () => $this->api->startFraudLabelsUpload($this->createRequest()),
            413,
            ErrorCode::PAYLOAD_TOO_LARGE,
            'payload too large'
        );
    }

    /**
     * Builds the request matching the `labels/upload.json` example.
     */
    private function createRequest(): LabelSubmissionUploadRequest
    {
        return new LabelSubmissionUploadRequest(['file_name' => 'fraud-labels-2026-08-31.csv']);
    }
}
