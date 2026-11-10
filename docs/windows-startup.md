# Windows startup — local Engram and SGIEL

## Scope and current status

The human selected Engram plus Apache/MySQL **at Windows boot before login**, not automatic Gentle Shell UI launch. Elevated setup was explicitly authorized with a brief controlled interruption, preservation of data/configuration and no Windows reboot.

| Component | Configuration | Observed check | Limit |
| --- | --- | --- | --- |
| Engram3.7.0 | Scheduled task `SGIELEngram`, boot trigger, owner identity S4U/Limited, no stored password, foreground `serve 7437`; no time limit;3 restart attempts at1minute intervals; allowed on battery | Task Running, owned process8320 at inspection; native doctor10/10 and active sgiel binding after transition | Actual pre-login boot not yet exercised; S4U cannot access network shares/EFS. Foreground mode is supervised by the task, not the daemon pidfile. |
| MySQL8.4.3 | Windows service `SGIELMySQL`, Auto, LocalService, original explicit my.ini/data directory | Running after graceful mysqladmin shutdown and SCM start | Actual reboot not exercised. Never launch a second MySQL on the same data directory. |
| Apache2.4.69 | Windows service `SGIELApache`, Auto, LocalService, original explicit httpd.conf | Registered but Stopped; original Laragon standalone Apache remains active | Human selected “No puedo hacerlo ahora” for Laragon Stop All. Transition and service-context verification remain pending. |

No promise of uninterrupted connectivity is possible during power loss, Windows shutdown or network outage. BIOS/UEFI “Restore on AC Power Loss” and UPS availability are outside this setup; Windows cannot power on a shut-down machine itself. No firmware settings, Windows autologon, firewall rules or broad PATH changes were made.

## Preserved configuration and recovery

Verified private config copies: ignored `storage/startup-backup-20261110/` contains original httpd.conf, my.ini, laragon.ini. Original MySQL data-directory DACL captured there before adding only LocalService Modify inheritance to its data folder. No database rows, credentials, schema or user account were changed. Original configuration files were not edited. Existing Laragon RunAtStartup=0 remains unchanged.

The native service install initially registered Apache but emitted port collision diagnostics because Laragon already owned80. A subsequent default `httpd -k shutdown` refused with AH00436 (no Apache2.4 service); it did not stop the standalone instance. No forced termination was used.

MySQL's first LocalService start failed; exact LocalService data-directory access was added after DACL backup, then SCM start passed. Engram task's initial detached `run -d` invocation returned1 while the old daemon was active. The owned daemon was stopped with its official `stop`; task action changed to foreground `serve 7437`, then Running and doctor passed. Scheduler LastTaskResult267009 (0x41301) denotes currently running, not a completed success code.

## Complete Apache transition when available

1. Stop the standalone Apache from Laragon UI (“Stop All”). If it also stops MySQL, restart only service SGIELMySQL.
2. Confirm the original Apache has exited and no unrelated process owns80/443. Never kill by port.
3. Start service SGIELApache and check Running, process owner and mounted SGIEL login. If configuration/ACL issues arise, inspect the exact error before changing privileges; do not switch to SYSTEM as a shortcut.
4. Use Windows service controls thereafter. Do not start duplicate Apache/MySQL from Laragon GUI.

No reboot has been authorized or performed. A later authorized restart followed by a check **before logging in** is needed to claim real boot verification. Until Apache transition finishes, do not claim the full stack starts successfully before login.

## Inspection commands (no mutation)

```powershell
Get-Service SGIELMySQL, SGIELApache
Get-CimInstance Win32_Service | Where-Object Name -in 'SGIELMySQL','SGIELApache' | Select-Object Name,State,StartMode,StartName
Get-ScheduledTask -TaskName SGIELEngram
Get-ScheduledTaskInfo -TaskName SGIELEngram
```

Use native Pi `mem_doctor` to validate Engram's contract and current session/project, not a process-presence check alone. Do not run `engram run -d` alongside the foreground task. Before changing/removing this setup, stop only the specifically owned task/service cleanly, preserve current configuration and memory, and obtain operation-scoped permission. Service removal commands are `httpd -k uninstall -n SGIELApache`, `mysqld --remove SGIELMySQL`; task removal is `Unregister-ScheduledTask SGIELEngram`. These are recovery reference, NOT automatically authorized execution. Restoring ACL must preserve any later unrelated changes.

## Official references

- [Microsoft: task security contexts](https://learn.microsoft.com/en-us/windows/win32/taskschd/security-contexts-for-running-tasks)
- [Microsoft: S4U logon type](https://learn.microsoft.com/en-us/windows/win32/taskschd/taskschedulerschema-logontype-simpletype)
- [MySQL8.4 Windows services](https://dev.mysql.com/doc/refman/8.4/en/windows-start-service.html)
- [Apache Windows console/service management](https://httpd.apache.org/docs/2.4/platform/windows.html)
