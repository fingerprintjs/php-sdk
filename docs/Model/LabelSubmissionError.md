# LabelSubmissionError Class

A stable error code and message describing why labels in a submission could not be applied.

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**code** | **string** | A stable, machine-readable code for the problem, such as &#x60;invalid_event_id&#x60; or &#x60;invalid_header&#x60;. The operation that returns the error lists the codes it can report. Branch on this rather than on &#x60;message&#x60;. |
**message** | **string** | A human-readable explanation of the problem, for logs and display. Its wording can change, so don&#39;t parse it. |

[[Back to Model list]](../../README.md#documentation-for-models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)