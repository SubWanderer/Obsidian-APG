# ChatPanel RAT - Indicators of Compromise
### Context
ChatPanel, a modular JavaScript RAT deployed through a malicious script downloaded via Discord under the guise of adult content.
### File and Certificate Indicators

|Artifact|Hash / value|
|---|---|
|JavaScript sample (SHA-256)|dfe522dfdde810a4f9a1007afbea541536b6d6af3c7a640de38aedce1eb44674|
|JavaScript sample (SHA-1)|00500413c54b38ab8bf8e83f379e375cda79c231|
|JavaScript sample (MD5)|47a5e71f1eea367ffe349fed717049a6|
|Certificate (SHA-256)|9a80e881b51dff13496f05892e156229b8fb39e3be43e01b4fae40347ad31d33|
|Certificate (SHA-1)|25812e00ae0952d85374419575054da3a0f724ad|
|Certificate public key (SPKI SHA-256)|35820ceba0ea72b81adc875b52c187158aba7c4175005b650c38d4ac5b3949cc|
|Certificate serial (hex)|1AF4C6377BA9949A4DFCB12AEFB2FA06|

### Network Indicators

|Indicator|Description|
|---|---|
|solitas[.]sbs|Configured C2 domain.|
|hxxps://solitas[.]sbs/2/api|Configured C2 base URL.|
|Mozilla/5.0 (Windows NT 10.0; Win64; x64) chatpanel/3|Hardcoded HTTP User-Agent.|
|/2/api/register.php  <br>/2/api/poll.php  <br>/2/api/plugin.php  <br>/2/api/ack.php|Active API references in the core. Correlate with the C2 domain or User-Agent.|
|/2/api/file.php|Unused file-related API reference; not evidence of file transfer.|

### Additional Artifacts

|Indicator|Description|
|---|---|
|SkSG7_|Sample-specific core identifier prefix.|
|1N7R97T0DH99|Functional build identifier in registration.|
|CN=Chatpanel|Subject and issuer of the embedded certificate.|
|Sync helper – auto-configured. Do not edit by hand.|Metadata marker preceding the core.|
|cargando recursos abcdefghij|Supporting padding artifact; correlate with other markers.|