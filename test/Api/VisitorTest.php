<?php

namespace Fingerprint\ServerSdk\Test\Api;

use Fingerprint\ServerSdk\Api\FingerprintApi;
use Fingerprint\ServerSdk\ApiException;
use Fingerprint\ServerSdk\Model\ErrorCode;
use Fingerprint\ServerSdk\Model\ErrorResponse;
use Fingerprint\ServerSdk\Test\MockHelper;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\RequestInterface;

/**
 * Tests for `/visitors/{visitor_id}`.
 *
 * @internal
 */
#[CoversClass(FingerprintApi::class)]
class VisitorTest extends ApiTestCase
{
    /**
     * Verifies deleteVisitorData sends correct request.
     *
     * @throws ApiException
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testDeleteVisitorData()
    {
        $visitorId = MockHelper::MOCK_VISITOR_ID;
        $this->mockHandler->append(function (RequestInterface $request) use ($visitorId) {
            $this->assertStringContainsString("/visitors/$visitorId", $request->getUri()->getPath());
            $this->assertEquals('DELETE', $request->getMethod());

            return new Response(200);
        });

        $this->api->deleteVisitorData($visitorId);
    }

    /**
     * Verifies deleteVisitorDataAsync sends correct request.
     */
    public function testDeleteVisitorDataAsync()
    {
        $visitorId = MockHelper::MOCK_VISITOR_ID;
        $this->mockHandler->append(function (RequestInterface $request) use ($visitorId) {
            $this->assertStringContainsString("/visitors/$visitorId", $request->getUri()->getPath());
            $this->assertEquals('DELETE', $request->getMethod());

            return new Response(200);
        });

        $this->api->deleteVisitorDataAsync($visitorId)->wait();
    }

    /**
     * Verifies deleteVisitorData throws 400 for incorrect visitor ID.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     *
     * @noinspection PhpPossiblePolymorphicInvocationInspection
     */
    public function testDeleteVisitorData400IncorrectVisitorId()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_400_VISITOR_ID_INVALID));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(400);

        try {
            $this->api->deleteVisitorData('invalid');
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals('invalid visitor id', $errorDetails->getError()->getMessage());
            $this->assertEquals(ErrorCode::REQUEST_CANNOT_BE_PARSED, $errorDetails->getError()->getCode());

            throw $e;
        }
    }

    /**
     * Verifies deleteVisitorData throws 400 for empty visitor ID.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     *
     * @noinspection PhpPossiblePolymorphicInvocationInspection
     */
    public function testDeleteVisitorData400VisitorIdRequired()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_400_VISITOR_ID_REQUIRED));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(400);

        try {
            $this->api->deleteVisitorData('');
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals('visitor id is required', $errorDetails->getError()->getMessage());
            $this->assertEquals(ErrorCode::REQUEST_CANNOT_BE_PARSED, $errorDetails->getError()->getCode());

            throw $e;
        }
    }

    /**
     * Verifies deleteVisitorData throws 403 for secret api key required error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testDeleteVisitorData403SecretApiKeyRequired()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_REQUIRED));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->deleteVisitorData(MockHelper::MOCK_VISITOR_ID);
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::SECRET_API_KEY_REQUIRED, $errorDetails->getError()->getCode());
            $this->assertEquals('secret API key in header is missing or empty', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies deleteVisitorData throws 403 for secret api key not found error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testDeleteVisitorData403SecretApiKeyNotFound()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_NOT_FOUND));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->deleteVisitorData(MockHelper::MOCK_VISITOR_ID);
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::SECRET_API_KEY_NOT_FOUND, $errorDetails->getError()->getCode());
            $this->assertEquals('no fingerprint workspace found for specified secret API key', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies deleteVisitorData throws 403 for feature not enabled.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     *
     * @noinspection PhpPossiblePolymorphicInvocationInspection
     */
    public function testDeleteVisitorData403FeatureNotEnabledError()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_FEATURE_NOT_ENABLED));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->deleteVisitorData(MockHelper::MOCK_VISITOR_ID);
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::FEATURE_NOT_ENABLED, $errorDetails->getError()->getCode());
            $this->assertEquals('feature not enabled', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies deleteVisitorData throws 403 for inactive subscription.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     *
     * @noinspection PhpPossiblePolymorphicInvocationInspection
     */
    public function testDeleteVisitorData403SubscriptionIsNotActive()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SUBSCRIPTION_IS_NOT_ACTIVE));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->deleteVisitorData(MockHelper::MOCK_VISITOR_ID);
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::SUBSCRIPTION_NOT_ACTIVE, $errorDetails->getError()->getCode());
            $this->assertEquals('forbidden', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies deleteVisitorData throws 404 for visitor not found.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     *
     * @noinspection PhpPossiblePolymorphicInvocationInspection
     */
    public function testDeleteVisitorData404Error()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_404_VISITOR_NOT_FOUND));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(404);

        try {
            $this->api->deleteVisitorData(MockHelper::MOCK_VISITOR_ID);
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::VISITOR_NOT_FOUND, $errorDetails->getError()->getCode());
            $this->assertEquals('visitor not found', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies deleteVisitorData throws 429 for too many requests error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testDeleteVisitorData429TooManyRequestsError()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_429_TOO_MANY_REQUESTS));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(429);

        try {
            $this->api->deleteVisitorData(MockHelper::MOCK_VISITOR_ID);
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::TOO_MANY_REQUESTS, $errorDetails->getError()->getCode());
            $this->assertEquals('too many requests', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * @throws \DateMalformedStringException
     * @throws GuzzleException
     */
    public function testDeleteVisitorDataConnectException(): void
    {
        $this->mockHandler->append(new ConnectException(
            'Connection timed out',
            new Request('DELETE', '/visitors/test')
        ));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessageMatches('/Connection timed out/');

        $this->api->deleteVisitorData('test-visitor');
    }

    public function testDeleteVisitorDataNon2xxStatusCode(): void
    {
        $this->mockHandler->append(new Response(301, [], ''));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(301);

        $this->api->deleteVisitorData('test');
    }
}
