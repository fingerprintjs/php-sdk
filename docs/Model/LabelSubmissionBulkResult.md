# LabelSubmissionBulkResult Class

The result of a bulk label submission.

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**source_id** | **string** | The ID of this submission. |
**source_type** | **string** | How the labels were submitted. Always &#x60;server_api&#x60; for &#x60;POST /labels/bulk&#x60;. See &#x60;source_type&#x60; on &#x60;GET /label-submissions/{source_id}&#x60; for every value. |
**status** | [**\Fingerprint\ServerSdk\Model\LabelSubmissionBulkOutcome**](LabelSubmissionBulkOutcome.md) |  |
**errors** | **array<string,\Fingerprint\ServerSdk\Model\LabelSubmissionError[]>** | Map of Event IDs to the reasons they were rejected. Omitted when &#x60;status&#x60; is &#x60;queued&#x60;. | [optional]

[[Back to Model list]](../../README.md#documentation-for-models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)