<?php

namespace Fingerprint\ServerSdk\Test\Api;

use Fingerprint\ServerSdk\Api\FingerprintApi;
use Fingerprint\ServerSdk\Configuration;
use Fingerprint\ServerSdk\Model\EventUpdate;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the `Content-Type` header is sent only for requests with a JSON body.
 *
 * @internal
 */
#[CoversClass(FingerprintApi::class)]
class ContentTypeHeaderTest extends TestCase
{
    private FingerprintApi $api;

    private MockHandler $mockHandler;

    public function setUp(): void
    {
        $this->mockHandler = new MockHandler();
        $client = new Client(['handler' => HandlerStack::create($this->mockHandler)]);
        $this->api = new FingerprintApi(new Configuration('test-api-key'), $client);
    }

    public function testUpdateEventSendsJsonContentType(): void
    {
        $this->mockHandler->append(new Response(200));

        $this->api->updateEvent('event-id', new EventUpdate(['linked_id' => 'test']));

        $this->assertSame('application/json', $this->mockHandler->getLastRequest()->getHeaderLine('Content-Type'));
    }

    public function testUpdateEventRequestHasJsonContentType(): void
    {
        $request = $this->api->updateEventRequest('event-id', new EventUpdate(['linked_id' => 'test']));

        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
    }

    public function testGetEventRequestHasNoContentType(): void
    {
        $this->assertFalse($this->api->getEventRequest('event-id')->hasHeader('Content-Type'));
    }

    public function testSearchEventsRequestHasNoContentType(): void
    {
        $this->assertFalse($this->api->searchEventsRequest(10)->hasHeader('Content-Type'));
    }

    public function testDeleteVisitorDataRequestHasNoContentType(): void
    {
        $this->assertFalse($this->api->deleteVisitorDataRequest('visitor-id')->hasHeader('Content-Type'));
    }
}
