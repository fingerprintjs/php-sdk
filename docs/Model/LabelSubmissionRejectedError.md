# LabelSubmissionRejectedError Class

An `ErrorResponse` for a label submission that was rejected outright, returned with a `422` by `POST /labels` and `POST /labels/bulk`. Nothing in the submission was stored or queued. `error` can be handled like any other `ErrorResponse`; `label_submission_errors` adds the reasons for each event at fault, so they can all be fixed at once.

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**error** | [**\Fingerprint\ServerSdk\Model\Error**](Error.md) |  |
**source_id** | **string** | The ID of this submission. Include it when contacting support for help. The submission was not accepted, so &#x60;GET /label-submissions/{source_id}&#x60; will return a 404. |
**label_submission_errors** | **array<string,\Fingerprint\ServerSdk\Model\LabelSubmissionError[]>** | Map of event IDs to the reasons the labels submitted for that event were rejected. |

[[Back to Model list]](../../README.md#documentation-for-models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)