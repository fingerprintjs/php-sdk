# LabelSubmissionEventOutcome Enum

The result of labelling the event:
* `applied` - The labels were stored, changing the event's labelled state.
* `unchanged` - The event's labelled state already matched every submitted label, nothing was changed.
* `rejected` - The labels could not be stored, and the event's labelled state is unchanged. See `errors`.


## Values

| Name | Value | Description |
| --- | --- | --- |
APPLIED | 'applied' |  |
UNCHANGED | 'unchanged' |  |
REJECTED | 'rejected' |  |

[[Back to Model list]](../../README.md#documentation-for-models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)