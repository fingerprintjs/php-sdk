<?php

namespace Fingerprint\ServerSdk\Test\Api;

use Fingerprint\ServerSdk\Api\FingerprintApi;
use Fingerprint\ServerSdk\ApiException;
use Fingerprint\ServerSdk\Configuration;
use Fingerprint\ServerSdk\Model\BotResult;
use Fingerprint\ServerSdk\Model\ErrorCode;
use Fingerprint\ServerSdk\Model\ErrorResponse;
use Fingerprint\ServerSdk\Model\Event;
use Fingerprint\ServerSdk\Model\EventSource;
use Fingerprint\ServerSdk\Model\Identification;
use Fingerprint\ServerSdk\Model\IdentificationConfidence;
use Fingerprint\ServerSdk\Model\IncrementalIdentificationStatus;
use Fingerprint\ServerSdk\Model\SDK;
use Fingerprint\ServerSdk\Model\SupplementaryIDHighRecall;
use Fingerprint\ServerSdk\Model\VpnOriginCountryConfidence;
use Fingerprint\ServerSdk\Test\MockHelper;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use PHPUnit\Framework\TestCase;

/**
 * Shared setup and helpers for FingerprintApi unit tests.
 *
 * @internal
 */
abstract class ApiTestCase extends TestCase
{
    protected FingerprintApi $api;

    protected MockHandler $mockHandler;

    protected Configuration $configuration;

    public function setUp(): void
    {
        $this->mockHandler = new MockHandler();
        $client = new Client(['handler' => HandlerStack::create($this->mockHandler)]);
        $this->configuration = new Configuration('test-api-key');
        $this->api = new FingerprintApi($this->configuration, $client);
    }

    /**
     * Runs the call and asserts it throws an ApiException with the given status
     * and an ErrorResponse holding the given error code and message.
     */
    protected function assertErrorResponse(\Closure $call, int $status, ErrorCode $code, string $message): void
    {
        try {
            $call();
        } catch (ApiException $e) {
            $this->assertSame($status, $e->getCode());
            $this->assertInstanceOf(ErrorResponse::class, $e->getErrorDetails());

            /** @var ErrorResponse $errorDetails */
            $errorDetails = $e->getErrorDetails();
            $this->assertSame($code, $errorDetails->getError()->getCode());
            $this->assertSame($message, $errorDetails->getError()->getMessage());

            return;
        }

        $this->fail('Expected ApiException was not thrown');
    }

    protected function parseQueryString(string $query): array
    {
        $queryArray = [];
        foreach (explode('&', $query) as $pair) {
            [$key, $value] = explode('=', $pair, 2) + [1 => ''];
            $key = urldecode($key);
            $value = urldecode($value);
            if (isset($queryArray[$key])) {
                if (!is_array($queryArray[$key])) {
                    $queryArray[$key] = [$queryArray[$key]];
                }
                $queryArray[$key][] = $value;
            } else {
                $queryArray[$key] = $value;
            }
        }

        return $queryArray;
    }

    protected function assertEvent(Event $event, \stdClass $actual): void
    {
        $this->assertEquals(MockHelper::MOCK_EVENT_ID, $event->getEventId());
        $this->assertEquals($actual->timestamp, $event->getTimestamp());
        $this->assertEquals(EventSource::DEVICE, $event->getSource());
        $this->assertEquals(IncrementalIdentificationStatus::COMPLETED, $event->getIncrementalIdentificationStatus());
        $this->assertEquals($actual->linked_id, $event->getLinkedId());
        $this->assertEquals(null, $event->getEnvironmentId());
        $this->assertEquals(null, $event->getSuspect());

        $sdk = $event->getSdk();
        $actualSdk = $actual->sdk;
        $this->assertEquals(SDK::class, get_class($sdk));
        $this->assertEquals($actualSdk->platform, $sdk->getPlatform());
        $this->assertEquals($actualSdk->version, $sdk->getVersion());
        $sdkIntegrations = $sdk->getIntegrations();
        $this->assertCount(1, $sdkIntegrations);
        $firstSdkIntegration = $sdkIntegrations[0];
        $actualIntegration = $actualSdk->integrations[0];
        $this->assertEquals($actualIntegration->name, $firstSdkIntegration->getName());
        $this->assertEquals($actualIntegration->version, $firstSdkIntegration->getVersion());
        $subIntegration = $firstSdkIntegration->getSubintegration();
        $actualSubIntegration = $actualIntegration->subintegration;
        $this->assertEquals($actualSubIntegration->name, $subIntegration->getName());
        $this->assertEquals($actualSubIntegration->version, $subIntegration->getVersion());

        $this->assertEquals($actual->replayed, $event->getReplayed());

        $identification = $event->getIdentification();
        $actualIdentification = $actual->identification;
        $this->assertEquals(Identification::class, get_class($identification));
        $this->assertEquals($actualIdentification->visitor_id, $identification->getVisitorId());
        $this->assertEquals($actualIdentification->visitor_found, $identification->getVisitorFound());
        $this->assertEquals($actualIdentification->first_seen_at, $identification->getFirstSeenAt());
        $this->assertEquals($actualIdentification->last_seen_at, $identification->getLastSeenAt());
        $identificationConfidence = $identification->getConfidence();
        $actualIdentificationConfidence = $actualIdentification->confidence;
        $this->assertEquals(IdentificationConfidence::class, get_class($identificationConfidence));
        $this->assertEquals($actualIdentificationConfidence->score, $identificationConfidence->getScore());
        $this->assertEquals($actualIdentificationConfidence->version, $identificationConfidence->getVersion());

        $supplementaryIdHighRecall = $event->getSupplementaryIdHighRecall();
        $actualSupplementaryIdHighRecall = $actual->supplementary_id_high_recall;
        $this->assertEquals(SupplementaryIDHighRecall::class, get_class($supplementaryIdHighRecall));
        $this->assertEquals($actualSupplementaryIdHighRecall->visitor_id, $supplementaryIdHighRecall->getVisitorId());
        $this->assertEquals($actualSupplementaryIdHighRecall->visitor_found, $supplementaryIdHighRecall->getVisitorFound());
        $this->assertEquals($actualSupplementaryIdHighRecall->first_seen_at, $supplementaryIdHighRecall->getFirstSeenAt());
        $this->assertEquals($actualSupplementaryIdHighRecall->last_seen_at, $supplementaryIdHighRecall->getLastSeenAt());
        $supplementaryIdHighRecallConfidence = $supplementaryIdHighRecall->getConfidence();
        $supplementaryIdHighRecallActualConfidence = $actualSupplementaryIdHighRecall->confidence;
        $this->assertEquals(IdentificationConfidence::class, get_class($supplementaryIdHighRecallConfidence));
        $this->assertEquals($supplementaryIdHighRecallActualConfidence->score, $supplementaryIdHighRecallConfidence->getScore());
        $this->assertEquals($supplementaryIdHighRecallActualConfidence->version, $supplementaryIdHighRecallConfidence->getVersion());

        $this->assertEquals([], $event->getTags());
        $this->assertEquals($actual->url, $event->getUrl());
        $this->assertEquals(null, $event->getBundleId());
        $this->assertEquals(null, $event->getPackageName());
        $this->assertEquals($actual->ip_address, $event->getIpAddress());
        $this->assertEquals($actual->user_agent, $event->getUserAgent());
        $this->assertEquals($actual->client_referrer, $event->getClientReferrer());

        $browserDetails = $event->getBrowserDetails();
        $actualBrowserDetails = $actual->browser_details;
        $this->assertEquals($actualBrowserDetails->browser_name, $browserDetails->getBrowserName());
        $this->assertEquals($actualBrowserDetails->browser_major_version, $browserDetails->getBrowserMajorVersion());
        $this->assertEquals($actualBrowserDetails->browser_full_version, $browserDetails->getBrowserFullVersion());
        $this->assertEquals($actualBrowserDetails->os, $browserDetails->getOs());
        $this->assertEquals($actualBrowserDetails->os_version, $browserDetails->getOsVersion());
        $this->assertEquals($actualBrowserDetails->device, $browserDetails->getDevice());

        $proximity = $event->getProximity();
        $actualProximity = $actual->proximity;
        $this->assertEquals($actualProximity->id, $proximity->getId());
        $this->assertEquals($actualProximity->precision_radius, $proximity->getPrecisionRadius());
        $this->assertEquals($actualProximity->confidence, $proximity->getConfidence());

        $this->assertEquals($actual->active_call, $event->getActiveCall());
        $this->assertEquals($actual->compromised_device_integrity, $event->getCompromisedDeviceIntegrity());

        $this->assertEquals(BotResult::NOT_DETECTED, $event->getBot());
        $this->assertEquals(null, $event->getBotType());
        $this->assertEquals(null, $event->getBotInfo());
        $this->assertEquals($actual->cloned_app, $event->getClonedApp());
        $this->assertEquals($actual->developer_tools, $event->getDeveloperTools());
        $this->assertEquals($actual->emulator, $event->getEmulator());
        $this->assertEquals($actual->factory_reset_timestamp, $event->getFactoryResetTimestamp());
        $this->assertEquals($actual->frida, $event->getFrida());

        $ipBlocklist = $event->getIpBlocklist();
        $actualIpBlocklist = $actual->ip_blocklist;
        $this->assertEquals($actualIpBlocklist->email_spam, $ipBlocklist->getEmailSpam());
        $this->assertEquals($actualIpBlocklist->attack_source, $ipBlocklist->getAttackSource());
        $this->assertEquals($actualIpBlocklist->tor_node, $ipBlocklist->getTorNode());

        $this->assertFalse($event->getVpn());
        $this->assertEquals('DE', $event->getVpnOriginCountry());
        $this->assertSame(VpnOriginCountryConfidence::HIGH, $event->getVpnOriginCountryConfidence());
        /* @noinspection SpellCheckingInspection */
        $this->assertEquals('Hlavni mesto Praha', $event->getIpInfo()->getV4()->getGeolocation()->getSubdivisions()[0]->getName());
        $this->assertFalse($event->getJailbroken());
        $this->assertFalse($event->getPrivacySettings());
        $this->assertFalse($event->getVirtualMachine());
        $this->assertFalse($event->getLocationSpoofing());
        $this->assertFalse($event->getHighActivityDevice());

        $rawDeviceAttributes = $event->getRawDeviceAttributes();
        $this->assertEquals(127, $rawDeviceAttributes->getArchitecture());
        $this->assertEquals(124.04347745512496, $rawDeviceAttributes->getAudio());
        $this->assertEquals('db3c1462576a399a03ae93d0ab9eb5c4', $rawDeviceAttributes->getCanvas()->getGeometry());
        $this->assertEquals('24', $rawDeviceAttributes->getColorDepth());
        $this->assertTrue($rawDeviceAttributes->getCookiesEnabled());
        $this->assertEquals(80, $rawDeviceAttributes->getBatteryLevel());
        $this->assertTrue($rawDeviceAttributes->getBatteryCharging());
        $this->assertTrue($rawDeviceAttributes->getBatteryLowPowerMode());
        $this->assertEquals('691e3845c85c202a1514b6fd7ef17065', $rawDeviceAttributes->getKeyboardLayoutHash());
        $this->assertEquals('en-US', $rawDeviceAttributes->getKeyboardLayoutName());

        $labels = $event->getLabels();
        $actualLabels = $actual->labels;
        $totalLabel = count($actualLabels);
        $this->assertCount($totalLabel, $labels);
        for ($i = 0; $i < $totalLabel; ++$i) {
            $this->assertEquals($actualLabels[$i]->label, $labels[$i]->getLabel());
            $this->assertEquals($actualLabels[$i]->prediction, $labels[$i]->getPrediction());
            $this->assertEquals($actualLabels[$i]->ml_score, $labels[$i]->getMlScore());
            $this->assertEquals($actualLabels[$i]->category, $labels[$i]->getCategory());
            $this->assertEquals($actualLabels[$i]->version, $labels[$i]->getVersion());
            $this->assertEquals($actualLabels[$i]->threshold, $labels[$i]->getThreshold());
        }
    }
}
