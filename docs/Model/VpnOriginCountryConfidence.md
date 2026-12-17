# VpnOriginCountryConfidence Enum

Confidence that `vpn_origin_country` is the country the device is really in: "low", "medium", or "high". It rates the country only and is independent of `vpn_confidence`, so a high-confidence VPN detection can come with a low-confidence origin country. A "high" country is reliable enough to act on by itself, a "medium" one suits a review step, and a "low" one should only be used together with other signals. Returned for browser (JavaScript agent) events only, never for iOS or Android. Omitted when `vpn_origin_country` is "unknown". This field is being rolled out gradually and is not yet returned for every workspace.

## Values

| Name | Value | Description |
| --- | --- | --- |
LOW | 'low' |  |
MEDIUM | 'medium' |  |
HIGH | 'high' |  |

[[Back to Model list]](../../README.md#documentation-for-models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)