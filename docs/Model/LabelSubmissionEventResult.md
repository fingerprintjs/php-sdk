# LabelSubmissionEventResult Class

The result of a synchronous label submission.

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**source_id** | **string** | The ID of this submission. |
**source_type** | **string** | How the labels were submitted. Always &#x60;server_api&#x60; for &#x60;POST /labels&#x60;. See &#x60;source_type&#x60; on &#x60;GET /label-submissions/{source_id}&#x60; for every value. |
**event_id** | **string** | The event ID that was labelled. |
**status** | [**\Fingerprint\ServerSdk\Model\LabelSubmissionEventOutcome**](LabelSubmissionEventOutcome.md) |  |
**errors** | [**\Fingerprint\ServerSdk\Model\LabelSubmissionError[]**](LabelSubmissionError.md) | The reasons the labels were rejected. Omitted unless &#x60;status&#x60; is &#x60;rejected&#x60;. | [optional]

[[Back to Model list]](../../README.md#documentation-for-models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)