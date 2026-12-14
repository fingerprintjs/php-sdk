<?php

namespace Fingerprint\ServerSdk\Test\Api;

use Fingerprint\ServerSdk\Api\FingerprintApi;
use Fingerprint\ServerSdk\ApiException;
use Fingerprint\ServerSdk\Model\BotInfoConfidence;
use Fingerprint\ServerSdk\Model\ErrorCode;
use Fingerprint\ServerSdk\Model\ErrorResponse;
use Fingerprint\ServerSdk\Model\SearchEventsBot;
use Fingerprint\ServerSdk\Model\SearchEventsBotInfo;
use Fingerprint\ServerSdk\Model\SearchEventsIncrementalIdentificationStatus;
use Fingerprint\ServerSdk\Model\SearchEventsSdkPlatform;
use Fingerprint\ServerSdk\Model\SearchEventsSource;
use Fingerprint\ServerSdk\Model\SearchEventsVpnConfidence;
use Fingerprint\ServerSdk\Test\MockHelper;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\RequestInterface;

/**
 * Tests for `/events`.
 *
 * @internal
 */
#[CoversClass(FingerprintApi::class)]
class EventsTest extends ApiTestCase
{
    /**
     * Verifies searchEvents sends only limit query parameter.
     *
     * @throws ApiException
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEventsWithOnlyLimit()
    {
        $this->mockHandler->append(function (RequestInterface $request) {
            $queryArray = $this->parseQueryString($request->getUri()->getQuery());
            $this->assertCount(2, $queryArray);
            $this->assertEquals('15', $queryArray['limit']);

            return MockHelper::getMockResponse(MockHelper::OPERATION_SEARCH_EVENTS);
        });

        $events = $this->api->searchEvents(15)->getEvents();

        $this->assertCount(1, $events);
        /* @noinspection SpellCheckingInspection */
        $this->assertEquals('Ibk1527CUFmcnjLwIs4A9', $events[0]->getIdentification()->getVisitorId());
    }

    /**
     * Verifies searchEventsRequest create query string with correct format for environment filtering.
     */
    public function testSearchEventsRequestMultipleEnvironment(): void
    {
        $request = $this->api->searchEventsRequest(environment: ['env1', 'env2']);
        $this->assertStringContainsString('environment=env1&environment=env2', $request->getUri()->getQuery());
    }

    /**
     * Verifies searchEvents sends subset of query parameters.
     *
     * @throws ApiException
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEventsWithPartialParams()
    {
        $this->mockHandler->append(function (RequestInterface $request) {
            $queryArray = $this->parseQueryString($request->getUri()->getQuery());
            $this->assertCount(5, $queryArray);
            $this->assertEquals('15', $queryArray['limit']);
            $this->assertEquals('true', $queryArray['reverse']);
            $this->assertEquals('linked_id', $queryArray['linked_id']);
            $this->assertEquals(MockHelper::MOCK_VISITOR_ID, $queryArray['visitor_id']);

            return MockHelper::getMockResponse(MockHelper::OPERATION_SEARCH_EVENTS);
        });

        $events = $this->api->searchEvents(15, visitor_id: MockHelper::MOCK_VISITOR_ID, linked_id: 'linked_id', reverse: true)->getEvents();

        $this->assertCount(1, $events);

        /** @noinspection SpellCheckingInspection */
        $visitorId = 'Ibk1527CUFmcnjLwIs4A9';
        $this->assertEquals($visitorId, $events[0]->getIdentification()->getVisitorId());
    }

    /**
     * Verifies searchEvents sends all query parameters correctly.
     *
     * @throws ApiException
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEventsWithAllParams()
    {
        $startDate = new \DateTime('2020-01-01 00:00:00');
        $endDate = new \DateTime('2020-01-02 00:00:00');

        $expected = [
            'limit' => 15,
            'pagination_key' => 'pagination',
            'visitor_id' => MockHelper::MOCK_VISITOR_ID,
            'high_recall_id' => 'high_recall_id',
            'bot' => [SearchEventsBot::GOOD, 'good'],
            'bot_info' => [SearchEventsBotInfo::ALL, 'all'],
            'bot_info_confidence' => [[BotInfoConfidence::HIGH, BotInfoConfidence::MEDIUM], ['high', 'medium']],
            'bot_info_provider' => [['google', 'openai'], ['google', 'openai']],
            'bot_info_name' => [['gemini', 'chatgpt'], ['gemini', 'chatgpt']],
            'ip_address' => '127.0.0.1/16',
            'asn' => 'asn',
            'linked_id' => 'linked_id',
            'url' => 'url',
            'bundle_id' => 'bundle_id',
            'package_name' => 'package_name',
            'origin' => 'origin',
            'start' => [$startDate, '2020-01-01T00:00:00.000+00:00'],
            'end' => $endDate->getTimestamp(),
            'reverse' => true,
            'suspect' => true,
            'vpn' => true,
            'virtual_machine' => true,
            'tampering' => true,
            'anti_detect_browser' => true,
            'incognito' => true,
            'privacy_settings' => true,
            'jailbroken' => true,
            'frida' => true,
            'factory_reset' => true,
            'cloned_app' => true,
            'emulator' => true,
            'root_apps' => true,
            'vpn_confidence' => [SearchEventsVpnConfidence::MEDIUM, 'medium'],
            'min_suspect_score' => '0.5',
            'developer_tools' => true,
            'location_spoofing' => true,
            'mitm_attack' => true,
            'proxy' => true,
            'sdk_version' => 'testSdkVersion',
            'sdk_platform' => [SearchEventsSdkPlatform::JS, 'js'],
            'environment' => [['env1', 'env2'], ['env1', 'env2']],
            'proximity_id' => 'testProximityId',
            'total_hits' => 100,
            'tor_node' => true,
            'incremental_identification_status' => [SearchEventsIncrementalIdentificationStatus::COMPLETED, 'completed'],
            'simulator' => true,
            'source' => [[SearchEventsSource::EDGE], ['edge']],
            'active_call' => false,
            'compromised_device_integrity' => true,
        ];

        $this->mockHandler->append(function (RequestInterface $request) use ($expected) {
            $queryArray = $this->parseQueryString($request->getUri()->getQuery());

            $extraKeys = ['ii'];

            $this->assertCount(count($expected) + count($extraKeys), $queryArray);
            foreach ($expected as $query => $value) {
                $this->assertArrayHasKey($query, $queryArray, "Missing query parameter: $query");
                $expectedValue = is_array($value) ? $value[1] : (is_bool($value) ? ($value ? 'true' : 'false') : $value);
                if (is_array($expectedValue)) {
                    $actualValue = is_array($queryArray[$query]) ? $queryArray[$query] : [$queryArray[$query]];
                    $expectedValueItems = implode(', ', $expectedValue);
                    $queryItems = implode(', ', $actualValue);
                    $this->assertArrayIsEqualToArrayIgnoringListOfKeys($expectedValue, $actualValue, [], "Array query parameter '$query' expected to have '$expectedValueItems' got '$queryItems'");
                } else {
                    $this->assertEquals($expectedValue, $queryArray[$query], "Query parameter '$query' expected '$expectedValue' got '$queryArray[$query]'");
                }
            }

            return MockHelper::getMockResponse(MockHelper::OPERATION_SEARCH_EVENTS);
        });

        $events = $this->api->searchEvents(
            limit: $expected['limit'],
            pagination_key: $expected['pagination_key'],
            visitor_id: $expected['visitor_id'],
            high_recall_id: $expected['high_recall_id'],
            bot: $expected['bot'][0],
            bot_info: $expected['bot_info'][0],
            bot_info_confidence: $expected['bot_info_confidence'][0],
            bot_info_provider: $expected['bot_info_provider'][0],
            bot_info_name: $expected['bot_info_name'][0],
            ip_address: $expected['ip_address'],
            asn: $expected['asn'],
            linked_id: $expected['linked_id'],
            url: $expected['url'],
            bundle_id: $expected['bundle_id'],
            package_name: $expected['package_name'],
            origin: $expected['origin'],
            start: $expected['start'][0],
            end: $expected['end'],
            reverse: $expected['reverse'],
            suspect: $expected['suspect'],
            vpn: $expected['vpn'],
            virtual_machine: $expected['virtual_machine'],
            tampering: $expected['tampering'],
            anti_detect_browser: $expected['anti_detect_browser'],
            incognito: $expected['incognito'],
            privacy_settings: $expected['privacy_settings'],
            jailbroken: $expected['jailbroken'],
            frida: $expected['frida'],
            factory_reset: $expected['factory_reset'],
            cloned_app: $expected['cloned_app'],
            emulator: $expected['emulator'],
            root_apps: $expected['root_apps'],
            vpn_confidence: $expected['vpn_confidence'][0],
            min_suspect_score: $expected['min_suspect_score'],
            developer_tools: $expected['developer_tools'],
            location_spoofing: $expected['location_spoofing'],
            mitm_attack: $expected['mitm_attack'],
            proxy: $expected['proxy'],
            sdk_version: $expected['sdk_version'],
            sdk_platform: $expected['sdk_platform'][0],
            environment: $expected['environment'],
            proximity_id: $expected['proximity_id'],
            total_hits: $expected['total_hits'],
            tor_node: $expected['tor_node'],
            incremental_identification_status: $expected['incremental_identification_status'][0],
            simulator: $expected['simulator'],
            source: $expected['source'][0],
            active_call: $expected['active_call'],
            compromised_device_integrity: $expected['compromised_device_integrity'],
        )->getEvents();

        $this->assertCount(1, $events);
        /* @noinspection SpellCheckingInspection */
        $this->assertEquals('Ibk1527CUFmcnjLwIs4A9', $events[0]->getIdentification()->getVisitorId());
    }

    /**
     * Verifies searchEventsAsync sends correct request.
     *
     * @throws ApiException
     * @throws GuzzleException
     */
    public function testSearchEventsAsyncWithOnlyLimit()
    {
        $this->mockHandler->append(function (RequestInterface $request) {
            $queryArray = $this->parseQueryString($request->getUri()->getQuery());
            $this->assertCount(2, $queryArray);
            $this->assertEquals('15', $queryArray['limit']);

            return MockHelper::getMockResponse(MockHelper::OPERATION_SEARCH_EVENTS);
        });

        $events = $this->api->searchEventsAsync(15)->wait()->getEvents();

        $this->assertCount(1, $events);
        /* @noinspection SpellCheckingInspection */
        $this->assertEquals('Ibk1527CUFmcnjLwIs4A9', $events[0]->getIdentification()->getVisitorId());
    }

    /**
     * Verifies searchEvents throws 400 for invalid visitor id.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEvents400VisitorIdInvalid()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_400_VISITOR_ID_INVALID));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(400);

        try {
            $this->api->searchEvents(visitor_id: 'invalid');
        } catch (ApiException $e) {
            $this->assertEquals(ErrorResponse::class, get_class($e->getErrorDetails()));

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertEquals(ErrorCode::REQUEST_CANNOT_BE_PARSED, $errorDetails->getError()->getCode());
            $this->assertEquals('invalid visitor id', $errorDetails->getError()->getMessage());

            throw $e;
        }
    }

    /**
     * Verifies searchEvents throws 403 for secret api key required error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEvents403SecretApiKeyRequired()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_REQUIRED));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->searchEvents();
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
     * Verifies searchEvents throws 403 for secret api key not found error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEvents403SecretApiKeyNotFound()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_NOT_FOUND));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->searchEvents();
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
     * Verifies searchEvents throws 403 for wrong region error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEvents403WrongRegion()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_WRONG_REGION));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);

        try {
            $this->api->searchEvents();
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
     * Verifies searchEvents throws 429 too many requests.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEvents429Error()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_429_TOO_MANY_REQUESTS));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(429);

        try {
            $this->api->searchEvents();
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
     * Verifies searchEvents throws 500 for internal error.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEvents500Error()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_500_INTERNAL_SERVER_ERROR));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(500);

        try {
            $this->api->searchEvents();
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
     * Verifies searchEvents throws 503.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEvents503Error()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_503_SERVICE_UNAVAILABLE));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(503);

        try {
            $this->api->searchEvents();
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
     * Verifies searchEvents throws 504.
     *
     * @throws GuzzleException
     * @throws \DateMalformedStringException
     */
    public function testSearchEvents504Error()
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_504_GATEWAY_TIMEOUT));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(504);

        try {
            $this->api->searchEvents();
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
     * @throws \DateMalformedStringException
     * @throws GuzzleException
     */
    public function testSearchEventsConnectException(): void
    {
        $this->mockHandler->append(new ConnectException(
            'DNS resolution failed',
            new Request('GET', '/events/search')
        ));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessageMatches('/DNS resolution failed/');

        $this->api->searchEvents(10);
    }

    public function testSearchEventsRequestLimitTooHigh(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->api->searchEventsRequest(limit: 101);
    }

    public function testSearchEventsRequestLimitTooLow(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->api->searchEventsRequest(limit: 0);
    }

    public function testSearchEventsRequestTotalHitsTooHigh(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->api->searchEventsRequest(total_hits: 1001);
    }

    public function testSearchEventsRequestTotalHitsTooLow(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->api->searchEventsRequest(total_hits: 0);
    }

    public function testSearchEventsRequestSourceTooMany(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->api->searchEventsRequest(source: [SearchEventsSource::EDGE, SearchEventsSource::EDGE]);
    }

    public function testSearchEventsNon2xxStatusCode(): void
    {
        $this->mockHandler->append(new Response(301, [], ''));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(301);

        $this->api->searchEvents(10);
    }
}
