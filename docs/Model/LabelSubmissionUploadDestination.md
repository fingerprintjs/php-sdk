# LabelSubmissionUploadDestination Class

A destination to upload a CSV file of Fraud Labels to.

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**source_id** | **string** | The ID of this submission. |
**source_type** | **string** | How the labels were submitted. Always &#x60;api_csv&#x60; for &#x60;POST /labels/upload&#x60;; the same file uploaded in the Dashboard is &#x60;dashboard_csv&#x60;. See &#x60;source_type&#x60; on &#x60;GET /label-submissions/{source_id}&#x60; for every value. |
**upload_url** | **string** | The URL you will &#x60;PUT&#x60; your file to. |
**upload_headers** | **array<string,string[]>** | Object of headers you must include when making your &#x60;PUT&#x60; request.  Each key is a header name, and each value is the list of values to send for that header.  These include &#x60;If-None-Match: *&#x60;, which makes the upload write-once: each &#x60;upload_url&#x60; accepts exactly one file. A second &#x60;PUT&#x60; to the same URL is rejected with &#x60;412 Precondition Failed&#x60;, because the submission is already bound to the file it received. Upload a different file by requesting a new &#x60;upload_url&#x60;.  This matters for retries. If a &#x60;PUT&#x60; fails in a way that leaves you unsure whether it arrived — a dropped connection, a timeout — retrying it may come back &#x60;412&#x60;, which means the original &#x60;PUT&#x60; succeeded and the file is being processed. Treat that as success rather than as an upload failure. A &#x60;409&#x60; means a concurrent &#x60;PUT&#x60; to the same URL is in flight. |

[[Back to Model list]](../../README.md#documentation-for-models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)