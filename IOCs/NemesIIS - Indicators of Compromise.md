# NemesIIS - Indicators of Compromise
### Context
NemesIIS (CVE-2026-142748), a critical unauthenticated remote code execution (RCE) vulnerability affecting ASP.NET on the .NET Framework, for which Microsoft released security updates less than 24 hours earlier as part of its December Patch Tuesday release.
### Network Indicators

| Indicator                                | Description                                       |
| ---------------------------------------- | ------------------------------------------------- |
| 23[.]95[.]230[.]28                       | IP associated with NemesIIS exploitation attempts |
| 23[.]154[.]136[.]177                     | IP associated with NemesIIS exploitation attempts |
| 23[.]157[.]88[.]31                       | IP associated with NemesIIS exploitation attempts |
| 38[.]91[.]106[.]5                        | IP associated with NemesIIS exploitation attempts |
| 38[.]99[.]82[.]151                       | IP associated with NemesIIS exploitation attempts |
| 38[.]107[.]226[.]234                     | IP associated with NemesIIS exploitation attempts |
| 38[.]114[.]123[.]5                       | IP associated with NemesIIS exploitation attempts |
| 38[.]143[.]66[.]60                       | IP associated with NemesIIS exploitation attempts |
| 64[.]227[.]158[.]5                       | IP associated with NemesIIS exploitation attempts |
| 67[.]220[.]72[.]79                       | IP associated with NemesIIS exploitation attempts |
| 67[.]220[.]73[.]34                       | IP associated with NemesIIS exploitation attempts |
| 67[.]220[.]85[.]202                      | IP associated with NemesIIS exploitation attempts |
| 134[.]209[.]196[.]5                      | IP associated with NemesIIS exploitation attempts |
| 134[.]209[.]214[.]41                     | IP associated with NemesIIS exploitation attempts |
| 137[.]184[.]195[.]44                     | IP associated with NemesIIS exploitation attempts |
| 138[.]197[.]154[.]169                    | IP associated with NemesIIS exploitation attempts |
| 159[.]65[.]90[.]60                       | IP associated with NemesIIS exploitation attempts |
| 162[.]243[.]114[.]228                    | IP associated with NemesIIS exploitation attempts |
| 169[.]197[.]142[.]15                     | IP associated with NemesIIS exploitation attempts |
| 178[.]62[.]196[.]82                      | IP associated with NemesIIS exploitation attempts |
| 178[.]128[.]46[.]165                     | IP associated with NemesIIS exploitation attempts |
| 180[.]102[.]245[.]171                    | IP associated with NemesIIS exploitation attempts |
| 203[.]55[.]81[.]2                        | IP associated with NemesIIS exploitation attempts |
| 211[.]167[.]32[.]172                     | IP associated with NemesIIS exploitation attempts |
| 211[.]167[.]38[.]218                     | IP associated with NemesIIS exploitation attempts |
| 211[.]167[.]38[.]226                     | IP associated with NemesIIS exploitation attempts |
| 211[.]167[.]49[.]15                      | IP associated with NemesIIS exploitation attempts |
| 211[.]167[.]49[.]80                      | IP associated with NemesIIS exploitation attempts |
| 216[.]36[.]117[.]81                      | IP associated with NemesIIS exploitation attempts |


| Miner URLs                  | Ports | Description                        |
| --------------------------- | ----- | ---------------------------------- |
| `pool.supportxmr[.]com`     | 443   | Primary mining pool                |
| `104.243.43[.]115`          | 443   | Secondary mining endpoint          |
| `pool-fr.supportxmr[.]com`  | 443   | France-designated fallback pool    |
| `pool-de.supportxmr[.]com`  | 443   | Germany-designated fallback pool   |
| `pool-aus.supportxmr[.]com` | 443   | Australia-designated fallback pool |

### Host and Request Indicators

| Indicator                               | Context                                                                                               |
| --------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| NEMESIIShosak00 through NEMESIIShosak03 | Distinctive command output delimiters associated with attempted ASP.NET machine key collection.       |
| C:\Windows\TEMP\o_??????.txt            | Potential staging file naming pattern associated with command output.                                 |
| machineKey / AutoGenKeys                | ASP.NET configuration and registry targets associated with attempted machine key collection.          |
| aspnet_webadmin / WinSxS                | Request path components observed in exploitation attempts.                                            |
| X-Marker                                | Custom HTTP response header used to verify code execution.                                            |
| Shared+Sub+New                          | VB.NET static constructor declaration as represented in IIS access logs.                              |
| HttpContext.Current.Response            | Reference to the active HTTP response within injected VB.NET code.                                    |
| WScript.Shell / StdOut.ReadAll          | Indicators of attempted operating system command execution and output retrieval within HTTP requests. |
### TDGate Indicators
| Indicator                                                        | Context                                                                                  |
| ---------------------------------------------------------------- | ---------------------------------------------------------------------------------------- |
| nw.exe                                                           | Observed filename associated with the Windows variant of TDGate.                         |
| f004643fe2538eae4051661e0a567498d46c81c934bf0e0a8ea2ed454e39cc41 | SHA-256 hash of the analyzed TDGate executable.                                          |
| .dsync_rs.cache                                                  | Embedded cache filename associated with agent identification and local state management. |
| __TD_DRIVES__                                                    | Distinctive internal marker associated with Windows logical drive enumeration.           |
| @@TDHOST@@ / @@TDBOOT@@                                          | Embedded configuration markers associated with C2 and bootstrap infrastructure.          |
| td-enc-v1                                                        | Distinctive protocol identifier associated with TDGate's application-layer encryption.   |
| td-gate.local / td-tun.local                                     | Internal hostname identifiers associated with gateway and tunneling functionality.       |
| 888317[.]xyz                                                     | TDGate C2 infrastructure                                                                 |
| Td-pool-01[.]f1push-eino[.]workers[.]dev                         | TDGate bootstrap infrastructure                                                          |
### NukeRat Indicators

| Indicator                                                        | Context                                      |
| ---------------------------------------------------------------- | -------------------------------------------- |
| 154.217.234[.]2                                                  | C2                                           |
| 5ca0e85ccae777ee3e0ffcf3588bc7fe03229753f4e9e49331426ef7a28c1257 | Sha of Nim based Implant                     |
| 220.246.52[.]148                                                 | IP tied to NukeRat Deployment + exploitation |
| 61.4.97[.]157                                                    | IP tied to NukeRat Deployment + exploitation |
### xmrig Indicators

| Indicator        | Context                                    |
| ---------------- | ------------------------------------------ |
| 104.243.43[.]115 | IP tied to xmrig Deployment + exploitation |
| supportxmr[.]com | URL tied to xmrig                          |

