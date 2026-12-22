<?php

namespace Fingerprint\ServerSdk\Test\Model;

use Fingerprint\ServerSdk\Model\Error;
use Fingerprint\ServerSdk\Model\ErrorCode;
use Fingerprint\ServerSdk\Model\LabelSubmissionError;
use Fingerprint\ServerSdk\Model\LabelSubmissionRejectedError;
use Fingerprint\ServerSdk\ObjectSerializer;
use Fingerprint\ServerSdk\Test\MockHelper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(LabelSubmissionRejectedError::class)]
class LabelSubmissionRejectedErrorTest extends TestCase
{
    /** @noinspection SpellCheckingInspection */
    private const SOURCE_ID = '1786370416667.4gsLK5';

    /** @noinspection SpellCheckingInspection */
    private const EVENT_ID = '1735401600000.AbCdEf';

    /**
     * Constructor without arguments should initialize all properties to null.
     */
    public function testConstructorDefaults(): void
    {
        $model = new LabelSubmissionRejectedError();

        $this->assertNull($model->getError());
        $this->assertNull($model->getSourceId());
        $this->assertNull($model->getLabelSubmissionErrors());
    }

    /**
     * Constructor should accept an array and populate the properties.
     */
    public function testConstructorWithData(): void
    {
        $data = self::exampleData();
        $model = new LabelSubmissionRejectedError($data);

        $this->assertSame($data['error'], $model->getError());
        $this->assertSame(self::SOURCE_ID, $model->getSourceId());
        $this->assertSame($data['label_submission_errors'], $model->getLabelSubmissionErrors());
    }

    /**
     * Setters should return the model instance for chaining.
     */
    public function testSettersReturnSelf(): void
    {
        $data = self::exampleData();
        $model = new LabelSubmissionRejectedError();

        $this->assertSame($model, $model->setError($data['error']));
        $this->assertSame($model, $model->setSourceId($data['source_id']));
        $this->assertSame($model, $model->setLabelSubmissionErrors($data['label_submission_errors']));
    }

    /**
     * The 422 example from the schema should deserialize into typed models, keeping errors keyed by event ID.
     *
     * @throws \DateMalformedStringException
     */
    public function testDeserializeFromMock(): void
    {
        $json = MockHelper::getMockFileContents('labels', 'labels_422_rejected.json');

        /** @var LabelSubmissionRejectedError $model */
        $model = ObjectSerializer::deserialize(json_decode($json), LabelSubmissionRejectedError::class);

        $this->assertInstanceOf(LabelSubmissionRejectedError::class, $model);
        $this->assertInstanceOf(Error::class, $model->getError());
        $this->assertSame(ErrorCode::LABEL_SUBMISSION_REJECTED, $model->getError()->getCode());
        $this->assertSame("the event can't be labeled, nothing was stored", $model->getError()->getMessage());
        $this->assertSame(self::SOURCE_ID, $model->getSourceId());

        $errors = $model->getLabelSubmissionErrors();
        $this->assertSame([self::EVENT_ID], array_keys($errors));
        $this->assertCount(1, $errors[self::EVENT_ID]);
        $this->assertInstanceOf(LabelSubmissionError::class, $errors[self::EVENT_ID][0]);
        $this->assertSame('event_too_old', $errors[self::EVENT_ID][0]->getCode());
        $this->assertSame('event is older than 30 days', $errors[self::EVENT_ID][0]->getMessage());
        $this->assertTrue($model->valid());
    }

    /**
     * Serialization should preserve all property values through a round-trip.
     *
     * @throws \DateMalformedStringException
     */
    public function testSerialization(): void
    {
        $model = new LabelSubmissionRejectedError(self::exampleData());

        $json = json_encode(ObjectSerializer::sanitizeForSerialization($model));
        $deserialized = ObjectSerializer::deserialize(json_decode($json), LabelSubmissionRejectedError::class);

        $this->assertSame($model->getError()->getCode(), $deserialized->getError()->getCode());
        $this->assertSame($model->getError()->getMessage(), $deserialized->getError()->getMessage());
        $this->assertSame($model->getSourceId(), $deserialized->getSourceId());
        $this->assertSame(
            'event_too_old',
            $deserialized->getLabelSubmissionErrors()[self::EVENT_ID][0]->getCode()
        );
    }

    /**
     * ArrayAccess interface should allow bracket notation for getting and setting properties.
     *
     * @noinspection PhpConditionAlreadyCheckedInspection
     */
    public function testArrayAccess(): void
    {
        $model = new LabelSubmissionRejectedError();

        $model['source_id'] = self::SOURCE_ID;
        $this->assertSame(self::SOURCE_ID, $model['source_id']);
        $this->assertTrue(isset($model['source_id']));

        unset($model['source_id']);
        $this->assertNull($model['source_id']);
    }

    /**
     * A fully populated model should be valid; a default-constructed model should report every required property.
     */
    public function testValidation(): void
    {
        $emptyModel = new LabelSubmissionRejectedError();
        $this->assertFalse($emptyModel->valid());
        $this->assertCount(3, $emptyModel->listInvalidProperties());

        $validModel = new LabelSubmissionRejectedError(self::exampleData());
        $this->assertTrue($validModel->valid());
        $this->assertEmpty($validModel->listInvalidProperties());
    }

    /**
     * __toString should return a pretty-printed JSON representation using the wire property names.
     */
    public function testToString(): void
    {
        $model = new LabelSubmissionRejectedError(self::exampleData());

        $decoded = json_decode((string) $model, true);
        $this->assertSame('label_submission_rejected', $decoded['error']['code']);
        $this->assertSame(self::SOURCE_ID, $decoded['source_id']);
        $this->assertSame('event_too_old', $decoded['label_submission_errors'][self::EVENT_ID][0]['code']);
    }

    /**
     * getModelName should return the OpenAPI model name.
     */
    public function testGetModelName(): void
    {
        $this->assertSame('LabelSubmissionRejectedError', (new LabelSubmissionRejectedError())->getModelName());
    }

    /**
     * @return array{error: Error, source_id: string, label_submission_errors: array<string, LabelSubmissionError[]>}
     */
    private static function exampleData(): array
    {
        return [
            'error' => new Error([
                'code' => ErrorCode::LABEL_SUBMISSION_REJECTED,
                'message' => "the event can't be labeled, nothing was stored",
            ]),
            'source_id' => self::SOURCE_ID,
            'label_submission_errors' => [
                self::EVENT_ID => [
                    new LabelSubmissionError(['code' => 'event_too_old', 'message' => 'event is older than 30 days']),
                ],
            ],
        ];
    }
}
