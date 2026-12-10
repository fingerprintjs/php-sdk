# LabelSubmissionEventRequest Class

Submits labels for a single event, processed synchronously.

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**event_id** | **string** | The event ID being labelled. Must be no more than 30 days old. |
**labels** | [**\Fingerprint\ServerSdk\Model\LabelSubmissionLabel[]**](LabelSubmissionLabel.md) | The list of labels to submit. A label may appear only once. |

[[Back to Model list]](../../README.md#documentation-for-models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)