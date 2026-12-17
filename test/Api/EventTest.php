<?php

namespace Fingerprint\ServerSdk\Test\Api;

use Fingerprint\ServerSdk\Api\FingerprintApi;
use Fingerprint\ServerSdk\ApiException;
use Fingerprint\ServerSdk\Model\ErrorCode;
use Fingerprint\ServerSdk\Model\ErrorResponse;
use Fingerprint\ServerSdk\Model\EventRuleAction;
use Fingerprint\ServerSdk\Model\EventUpdate;
use Fingerprint\ServerSdk\Model\RuleActionType;
use Fingerprint\ServerSdk\Test\MockHelper;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Utils;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\RequestInterface;

/**
 * Tests for `/events/{event_id}`.
 *
 * @internal
 */
#[CoversClass(FingerprintApi::class)]
class EventTest extends ApiTestCase
{
    /**
     * Verifies getEvent deserializes all data correctly.
     *
     * @throws ApiException
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEvent()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_GET_EVENT));

        $actual = json_decode(MockHelper::getMockData(MockHelper::OPERATION_GET_EVENT)['contents']);
        $event = $this->api->getEvent(MockHelper::MOCK_EVENT_ID);

        $this->assertEvent($event, $actual);
    }

    /**
     * Verifies getEvent raw response matches the mock JSON.
     *
     * @throws ApiException
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEventRawResponse()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_GET_EVENT));

        $response = $this->api->getEventWithHttpInfo(MockHelper::MOCK_EVENT_ID)[1];
        $mockedResult = Utils::jsonDecode(MockHelper::getMockData(MockHelper::OPERATION_GET_EVENT)['contents']);
        $this->assertEquals($mockedResult, Utils::jsonDecode($response->getBody()->getContents()));
    }

    /**
     * Verifies unknown fields don't break model deserialization.
     *
     * @throws ApiException
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEventParsedModelWithUnknownField()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_GET_EVENT_UNKNOWN_FIELD));

        $event = $this->api->getEvent(MockHelper::MOCK_EVENT_ID);
        $this->assertFalse($event->getIncognito());
    }

    /**
     * Verifies getEvent operation with ruleset evaluation.
     *
     * @throws ApiException
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEventWithRuleset()
    {
        $eventId = MockHelper::MOCK_EVENT_ID;
        $rulesetId = MockHelper::MOCK_RULESET_ID;
        $this->mockHandler->append(function (RequestInterface $request) use ($eventId, $rulesetId) {
            $this->assertStringContainsString("/events/$eventId", $request->getUri()->getPath());
            $queryArray = $this->parseQueryString($request->getUri()->getQuery());
            $this->assertCount(2, $queryArray);
            $this->assertEquals($rulesetId, $queryArray['ruleset_id']);

            return MockHelper::getMockResponse(MockHelper::OPERATION_GET_EVENT_WITH_RULESET);
        });

        $event = $this->api->getEvent($eventId, $rulesetId);
        $actual = json_decode(MockHelper::getMockData(MockHelper::OPERATION_GET_EVENT_WITH_RULESET)['contents']);

        $ruleAction = $event->getRuleAction();
        $actualRuleAction = $actual->rule_action;
        $this->assertEquals(EventRuleAction::class, get_class($ruleAction));
        $this->assertEquals(RuleActionType::BLOCK, $ruleAction->getType());
        $this->assertEquals($actualRuleAction->status_code, $ruleAction->getStatusCode());
        $this->assertEquals($actualRuleAction->rule_id, $ruleAction->getRuleId());
        $this->assertEquals($actualRuleAction->rule_expression, $ruleAction->getRuleExpression());
        $this->assertEquals($actualRuleAction->ruleset_id, $ruleAction->getRulesetId());
        $this->assertEquals('2026-01-01T12:30:00.123Z', $ruleAction->getRulesetUpdatedAt());

        $ruleActionHeaders = $ruleAction->getHeaders();
        $actualRuleActionHeaders = $actualRuleAction->headers;
        $this->assertSameSize($actualRuleActionHeaders, $ruleActionHeaders);
        for ($i = 0; $i < count($ruleActionHeaders); ++$i) {
            $actualRuleActionHeader = $actualRuleActionHeaders[$i];
            $ruleActionHeader = $ruleActionHeaders[$i];
            $this->assertEquals($actualRuleActionHeader->name, $ruleActionHeader->getName());
            $this->assertEquals($actualRuleActionHeader->value, $ruleActionHeader->getValue());
        }
    }

    /**
     * Verifies unknown fields are preserved in the raw response.
     *
     * @throws ApiException
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetUnknownFieldFromEvent()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_GET_EVENT_UNKNOWN_FIELD));

        $response = $this->api->getEventWithHttpInfo(MockHelper::MOCK_EVENT_ID)[1];
        $responseBody = Utils::jsonDecode($response->getBody()->getContents());
        $this->assertEquals('unknown_field_value', $responseBody->unknown_field);
        $this->assertEquals('unknown_sub_field_value', $responseBody->browser_details->unknown_sub_field);
    }

    /**
     * Verifies getEventAsync sends correct request.
     */
    public function testGetEventAsync()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_GET_EVENT));

        $actual = json_decode(MockHelper::getMockData(MockHelper::OPERATION_GET_EVENT)['contents']);
        $event = $this->api->getEventAsync(MockHelper::MOCK_EVENT_ID)->wait();

        $this->assertEvent($event, $actual);
    }

    /**
     * Verifies getEvent throws 400 for invalid event_id.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEvent400InvalidEventId()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_400_INVALID_EVENT_ID));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(400);

        try {
            $this->api->getEvent('invalid');
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::REQUEST_CANNOT_BE_PARSED, $errorDetails->getError()->getCode());
            $this->assertEquals('invalid event_id', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies getEvent throws 400 when ruleset not found.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEvent400RulesetNotFound()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_400_RULESET_NOT_FOUND));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(400);

        try {
            $this->api->getEvent(MockHelper::MOCK_EVENT_ID, 'invalid');
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::RULESET_NOT_FOUND, $errorDetails->getError()->getCode());
            $this->assertEquals('ruleset not found', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies getEvent throws 403 for secret api key required error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEvent403SecretApiKeyRequired()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_REQUIRED));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->getEvent(MockHelper::MOCK_EVENT_ID);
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
     * Verifies getEvent throws 403 for secret api key not found error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEvent403SecretApiKeyNotFound()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_NOT_FOUND));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->getEvent(MockHelper::MOCK_EVENT_ID);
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
     * Verifies getEvent throws 404 for event not found error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEvent404EventNotFoundError()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_404_EVENT_NOT_FOUND));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(404);

        try {
            $this->api->getEvent(MockHelper::MOCK_EVENT_ID);
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::EVENT_NOT_FOUND, $errorDetails->getError()->getCode());
            $this->assertEquals('event id not found', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies getEvent throws 429 for too many requests error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEvent429TooManyRequestsError()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_429_TOO_MANY_REQUESTS));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(429);

        try {
            $this->api->getEvent(MockHelper::MOCK_EVENT_ID);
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
     * Verifies getEvent throws 500 for internal error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEvent500Error()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_500_INTERNAL_SERVER_ERROR));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(500);

        try {
            $this->api->getEvent(MockHelper::MOCK_EVENT_ID);
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::FAILED, $errorDetails->getError()->getCode());
            $this->assertEquals('internal server error', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies getEvent throws 503.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEvent503Error()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_503_SERVICE_UNAVAILABLE));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(503);

        try {
            $this->api->getEvent(MockHelper::MOCK_EVENT_ID);
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::SERVICE_UNAVAILABLE, $errorDetails->getError()->getCode());
            $this->assertEquals('service temporarily unavailable', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies getEvent throws 504.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testGetEvent504Error()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_504_GATEWAY_TIMEOUT));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(504);

        try {
            $this->api->getEvent(MockHelper::MOCK_EVENT_ID);
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::FAILED, $errorDetails->getError()->getCode());
            $this->assertEquals('gateway timeout', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies updateEvent sends correct request body and method.
     *
     * @throws ApiException
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testUpdateEvent()
    {
        $this->mockHandler->append(new Response(200));
        $body = new EventUpdate([
            'linked_id' => 'test',
            'tags' => [
                'test' => 'true',
            ],
            'suspect' => false,
        ]);
        $this->api->updateEvent(MockHelper::MOCK_EVENT_ID, $body);

        $req = $this->mockHandler->getLastRequest();
        $this->assertEquals($req->getBody()->getContents(), json_encode([
            'linked_id' => 'test',
            'tags' => [
                'test' => 'true',
            ],
            'suspect' => false,
        ]));
        $this->assertEquals('PATCH', $req->getMethod());
    }

    /**
     * Verifies updateEventAsync sends correct request body and method.
     */
    public function testUpdateEventAsync()
    {
        $this->mockHandler->append(new Response(200));
        $body = new EventUpdate([
            'linked_id' => 'test',
            'tags' => [
                'test' => 'true',
            ],
            'suspect' => false,
        ]);
        $this->api->updateEventAsync(MockHelper::MOCK_EVENT_ID, $body)->wait();

        $req = $this->mockHandler->getLastRequest();
        $this->assertEquals($req->getBody()->getContents(), json_encode([
            'linked_id' => 'test',
            'tags' => [
                'test' => 'true',
            ],
            'suspect' => false,
        ]));
        $this->assertEquals('PATCH', $req->getMethod());
    }

    /**
     * Verifies getEvent throws 400 for invalid request body.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testUpdateEvent400RequestBodyInvalid()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_400_REQUEST_BODY_INVALID));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(400);

        try {
            $this->api->updateEvent(MockHelper::MOCK_EVENT_ID, new EventUpdate());
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::REQUEST_CANNOT_BE_PARSED, $errorDetails->getError()->getCode());
            $this->assertEquals('request body is not valid', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies updateEvent throws 403 for secret api key required error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testUpdateEvent403SecretApiKeyRequired()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_REQUIRED));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->updateEvent(MockHelper::MOCK_EVENT_ID, new EventUpdate());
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
     * Verifies updateEvent throws 403 for secret api key not found error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testUpdateEvent403SecretApiKeyNotFound()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_NOT_FOUND));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->updateEvent(MockHelper::MOCK_EVENT_ID, new EventUpdate());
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
     * Verifies updateEvent throws 403 for wrong region error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testUpdateEvent403WrongRegion()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_WRONG_REGION));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->updateEvent(MockHelper::MOCK_EVENT_ID, new EventUpdate());
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::WRONG_REGION, $errorDetails->getError()->getCode());
            $this->assertEquals('wrong region', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies updateEvent throws 404 for event not found error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testUpdateEvent404EventNotFoundError()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_404_EVENT_NOT_FOUND));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(404);

        try {
            $this->api->updateEvent('invalid', new EventUpdate());
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::EVENT_NOT_FOUND, $errorDetails->getError()->getCode());
            $this->assertEquals('event id not found', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies updateEvent throws 409 for state not ready error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testUpdateEvent409StateNotReadyError()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_409_STATE_NOT_READY));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(409);

        try {
            $this->api->updateEvent(MockHelper::MOCK_EVENT_ID, new EventUpdate());
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::STATE_NOT_READY, $errorDetails->getError()->getCode());
            $this->assertEquals('resource is not mutable yet, try again', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * @throws \DateMalformedStringException
     * @throws GuzzleException
     */
    public function testGetEventConnectException(): void
    {
        $this->mockHandler->append(new ConnectException(
            'Connection refused',
            new Request('GET', '/events/test')
        ));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessageMatches('/Connection refused/');

        $this->api->getEvent('test');
    }

    /**
     * @throws \DateMalformedStringException
     * @throws GuzzleException
     */
    public function testUpdateEventConnectException(): void
    {
        $this->mockHandler->append(new ConnectException(
            'Network unreachable',
            new Request('PATCH', '/events/test')
        ));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessageMatches('/Network unreachable/');

        $this->api->updateEvent('test', new EventUpdate());
    }

    public function testGetEventWithInvalidJson(): void
    {
        $this->mockHandler->append(new Response(200, [], 'not-valid-json'));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessageMatches('/Error JSON decoding/');

        $this->api->getEvent('test');
    }

    public function testGetEventNon2xxStatusCode(): void
    {
        $this->mockHandler->append(new Response(301, [], ''));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(301);

        $this->api->getEvent('test');
    }

    public function testUpdateEventNon2xxStatusCode(): void
    {
        $this->mockHandler->append(new Response(301, [], ''));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(301);

        $this->api->updateEvent('test', new EventUpdate());
    }
}
