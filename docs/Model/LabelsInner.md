# LabelsInner Class

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**label** | **string** | Customer-facing label name defined by the customer. |
**category** | **string** | The fraud category of the label, chosen when the label was created, for example &#x60;payment_fraud&#x60; or &#x60;account_takeover&#x60;. | [optional]
**prediction** | **bool** |  | [optional]
**ml_score** | **float** | Raw model score between 0 and 1. | [optional]
**version** | **string** | The version of the model that produced this prediction. Each label has a separate model for each platform (web, iOS and Android) with its own version, so compare versions only for the same label and platform. | [optional]
**threshold** | **float** | The threshold this prediction used. &#x60;prediction&#x60; is &#x60;true&#x60; when &#x60;ml_score&#x60; is greater than or equal to &#x60;threshold&#x60;. You can change the threshold for each label in the Dashboard. | [optional]

[[Back to Model list]](../../README.md#documentation-for-models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)