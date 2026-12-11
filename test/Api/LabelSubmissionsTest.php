<?php

namespace Fingerprint\ServerSdk\Test\Api;

use Fingerprint\ServerSdk\Api\FingerprintApi;
use Fingerprint\ServerSdk\Model\ErrorCode;
use Fingerprint\ServerSdk\Model\LabelSubmissionSearch;
use Fingerprint\ServerSdk\Model\LabelSubmissionStatus;
use Fingerprint\ServerSdk\Test\MockHelper;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\RequestInterface;

/**
 * Tests for `/label-submissions`.
 *
 * @internal
 */
#[CoversClass(FingerprintApi::class)]
class LabelSubmissionsTest extends ApiTestCase
{
    /**
     * Verifies listLabelSubmissions sends no filters by default and deserializes the submissions.
     */
    public function testListLabelSubmissions(): void
    {
        $this->mockHandler->append(function (RequestInterface $request) {
            $this->assertSame('GET', $request->getMethod());
            $this->assertSame('/v4/label-submissions', $request->getUri()->getPath());
            $queryArray = $this->parseQueryString($request->getUri()->getQuery());
            $this->assertSame(['ii'], array_keys($queryArray));

            return MockHelper::getMockResponse(MockHelper::OPERATION_LIST_LABEL_SUBMISSIONS);
        });

        $search = $this->api->listLabelSubmissions();

        $this->assertInstanceOf(LabelSubmissionSearch::class, $search);
        /* @noinspection SpellCheckingInspection */
        $this->assertSame('MTc4NjM3MDQwOTIxMDoxNzg2MzcwNDA5MjEwLm1RN3ZSdA', $search->getPaginationKey());

        $submissions = $search->getSubmissions();
        $this->assertCount(2, $submissions);

        $completed = $submissions[0];
        /* @noinspection SpellCheckingInspection */
        $this->assertSame('1786370416667.4gsLK5', $completed->getSourceId());
        $this->assertSame('api_csv', $completed->getSourceType());
        $this->assertSame('fraud-labels-2026-08-31.csv', $completed->getSourceContext());
        $this->assertEquals(new \DateTime('2026-08-31T09:12:44+00:00'), $completed->getSubmittedAt());
        $this->assertSame(LabelSubmissionStatus::COMPLETED, $completed->getStatus());
        $this->assertSame(2, $completed->getTotalApplied());
        $this->assertSame(1, $completed->getTotalUnchanged());
        $this->assertSame(1, $completed->getTotalRejected());
        $this->assertSame(1, $completed->getTotalUnprocessable());

        $running = $submissions[1];
        $this->assertSame('server_api', $running->getSourceType());
        $this->assertSame(LabelSubmissionStatus::RUNNING, $running->getStatus());
        $this->assertNull($running->getSourceContext());
        $this->assertNull($running->getTotalApplied());
    }

    /**
     * Verifies every filter is sent, with `status` repeated once per value.
     */
    public function testListLabelSubmissionsWithAllParams(): void
    {
        $this->mockHandler->append(function (RequestInterface $request) {
            $query = $request->getUri()->getQuery();
            $this->assertStringContainsString('status=queued&status=failed', $query);

            $queryArray = $this->parseQueryString($query);
            $this->assertSame(['queued', 'failed'], $queryArray['status']);
            $this->assertSame('5', $queryArray['limit']);
            $this->assertSame('next-page', $queryArray['pagination_key']);

            return MockHelper::getMockResponse(MockHelper::OPERATION_LIST_LABEL_SUBMISSIONS);
        });

        $this->api->listLabelSubmissions(
            [LabelSubmissionStatus::QUEUED, LabelSubmissionStatus::FAILED],
            5,
            'next-page'
        );
    }

    /**
     * Verifies listLabelSubmissionsAsync resolves to the deserialized submissions.
     */
    public function testListLabelSubmissionsAsync(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_LIST_LABEL_SUBMISSIONS));

        $search = $this->api->listLabelSubmissionsAsync(limit: 2)->wait();

        $this->assertInstanceOf(LabelSubmissionSearch::class, $search);
        $this->assertCount(2, $search->getSubmissions());
    }

    public function testListLabelSubmissionsRequestLimitTooHigh(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->api->listLabelSubmissionsRequest(limit: 101);
    }

    public function testListLabelSubmissionsRequestLimitTooLow(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->api->listLabelSubmissionsRequest(limit: 0);
    }

    public function testListLabelSubmissions400StatusInvalid(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_400_LABEL_SUBMISSION_STATUS_INVALID));

        $this->assertErrorResponse(
            fn () => $this->api->listLabelSubmissions(),
            400,
            ErrorCode::REQUEST_CANNOT_BE_PARSED,
            'invalid status'
        );
    }

    public function testListLabelSubmissions403SecretApiKeyRequired(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_403_SECRET_API_KEY_REQUIRED));

        $this->assertErrorResponse(
            fn () => $this->api->listLabelSubmissions(),
            403,
            ErrorCode::SECRET_API_KEY_REQUIRED,
            'secret API key in header is missing or empty'
        );
    }

    public function testListLabelSubmissions500InternalServerError(): void
    {
        $this->mockHandler->append(MockHelper::getMockResponse(MockHelper::OPERATION_ERROR_500_INTERNAL_SERVER_ERROR));

        $this->assertErrorResponse(
            fn () => $this->api->listLabelSubmissions(),
            500,
            ErrorCode::FAILED,
            'internal server error'
        );
    }
}
