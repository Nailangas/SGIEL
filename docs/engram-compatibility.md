# Engram compatibility incident — resolved with an explicitly authorized clean store

## Current outcome

The human explicitly chose to abandon the deleted prior store: "Decido explícitamente comenzar sin la base anterior. No quiero recuperar ningún recuerdo ni archivo previo. Inicializá una base limpia con el nuevo Engram Core 3.7.0, arrancá el servicio y continuá con el MVP de SGIEL."

Core3.7.0 was started using `C:/Users/naila/bin/engram-3.7.0/extracted/engram.exe run -d`. The official checksum-verified executable initialized a NEW default store, with no recovery or import of prior files. `ps` reports server3.7.0 and CLI3.7.0 running; the bundled3.5.2 executable was not replaced. An immediate first memory connection was unavailable before readiness; subsequent native `mem_doctor` succeeded: project `sgiel`,10 checks OK,0 warnings/errors/blocked, active caller session binding. This confirms the companion runtime-contract gate is satisfied. First canonical configuration memory saved successfully as observation1 only after that verification.

No previous memories were restored. No OS boot autostart, persistent PATH change, Shell pin update, or general toolchain upgrade is claimed. Retain this separate executable: launch with `run -d` if needed; inspect with `ps`; use its documented daemon supervisor rather than killing arbitrary port owners. The earlier no-backup blocker was explicitly superseded by the human's clean-start decision. Historical evidence below is preserved, not current status.

## Historical diagnosis

## Observed state

Pi memory calls (`mem_context`, `mem_doctor`) reject the runtime contract before dispatch: expected `engram.pi-http-runtime/v1`. No successful memory read, write, summary save or archive is claimed.

The active environment points `ENGRAM_BIN` at the bundled `gentle-pi/bin/engram-guard`; the configured service origin is loopback port7437. The inspected guard intentionally exits78 without opening or changing a memory store. It exists to prevent unsafe store access when startup compatibility is unverified or the bundled core is missing.

## Inspected evidence

Human explicitly authorized read-only diagnosis of Engram integration files under the installed Gentle Shell version4.7.0-1.5.0 and status/contract queries to the local service. No configuration changes, update, restart, migration, store reads or credential reads were authorized by that diagnostic choice.

The scoped explorer inspected `lib/gentle-shell-bundled.ts` and reported startup verification requiring `/compatibility` evidence including ready status, active reuse authorization and `startup-verified-store-v1`; `/health` is used for version evidence. Its HTTP tool refused the loopback request. Consequently the running server's version, compatibility response, store format and actual root cause remain UNVERIFIED. The runtime contract and startup compatibility capability serve different gates; their names alone do not prove a protocol-version mismatch.

## Official compatibility research

[Engram runtime contract](https://github.com/Gentleman-Programming/engram/blob/main/docs/RUNTIME-CONTRACT.md) specifies read-only `/runtime-contract` with exact `engram.pi-http-runtime/v1` projection. This is separate from startup `/compatibility`; a startup-ready server can still fail the companion's runtime-contract check.

[Gentle Shell startup safety](https://github.com/Gentleman-Programming/gentle-shell/blob/main/docs/bundled-install.md) documents guard-plus-verified-URL as a normal configuration: the guard alone is NOT proof that startup disabled memory. Do not infer a disabled server merely from ENGRAM_BIN. The earlier diagnosis suggesting that inference was incomplete. Current environment has both guard and URL, so actual endpoint evidence remains necessary.

[Upstream issue2278](https://github.com/Gentleman-Programming/engram/issues/2278) records that some old stores lack a supported full-state migration path even with newer cores; this does not establish that the local store matches that catalog. No upgrade or migration can be selected from version assumptions. Do not edit schema or use lossy export/import as an unapproved repair.

The latest human authorizes pursuing a safe fix, but no concrete repair prerequisites or successful service/store inspection have been established. Prior network-tool denial is not bypass authority; no alternate transport has been used to circumvent it.

## Confirmed installed mismatch and repair prerequisites

Human-approved metadata inspection confirmed companion `gentle-engram`0.7.0 with an unversioned `npm:gentle-engram` package entry, while the bundled executable is Core3.5.2. Exact active executable was `C:/Users/naila/AppData/Local/gentle-shell/runtime/engram-3.5.2/engram.exe` (PID32132 during inspection), launched in serve mode by bundled Node (parent PID2944); no custom data-dir flag. No TCP listener on7437 was reported by Windows at that moment. Therefore installed version skew is proven, but a live HTTP404 response is not proven; absence of listener can also explain the unreadable-contract error.

[Official Core3.7.0 release](https://github.com/Gentleman-Programming/engram/releases/tag/v3.7.0) pairs with companion0.7.0 and requires backup/config preservation, verified release checksums, restart by the owning supervisor and Pi restart. [Release policy](https://github.com/Gentleman-Programming/engram/blob/v3.7.0/docs/RELEASE-POLICY.md) requires retaining a known-good release/config and relevant data backup for rollback. Do not downgrade the companion merely to bypass contract qualification or replace the pinned bundled binary in place.

Approved default-store metadata inspection found `.engram/engram.db` plus nonempty WAL/SHM. No contents were read. A consistent full backup has NOT been made: the active process still owns the store, and no verified clean supervisor shutdown route was established. Backup destination approved by the human is `C:/Users/naila/.engram-backup-before-compatibility`; never overwrite an existing backup. Quiescence, backup verification, authenticated artifact/checksum and rollback preparation remain mandatory before upgrade. No process was killed, server restarted, package changed, store copied or database opened.

## Latest resumed preparation

Core3.7.0 was downloaded from the official GitHub release to the human-approved `C:/Users/naila/bin/engram-3.7.0/`. Archive SHA256 matched both the downloaded release manifest and expected `0798d5805e7128c52bd4121bdef0a25c8712b7edf55129fb9f8789c1c0ec2013`; extracted executable reports3.7.0. Bundled runtime was not replaced. No new daemon started.

Resumed Windows process/listener check found no Engram process/listener7437. `mem_current_project` reports server unreachable; session/project still unverified, no memory save attempted. Quiescent backup preparation failed exit1 BEFORE copying because `C:/Users/naila/.engram` no longer exists. Independent existence checks also found no approved backup or validation directory. HOME/USERPROFILE still point to C:/Users/naila and ENGRAM_DATA_DIR is unset. Do not infer data deletion or create a fresh store: previous store location/relocation must be resolved with the human. No source backup was made and migration remains unverified. Await original-store location or authorization for a bounded metadata-only search; never print memory contents.

Human disposition after missing-store discovery: selected "Lo eliminé; detener reparación para decidir recuperación". Repair stopped explicitly. Do not search wider locations, initialize a fresh store, start daemon, or attempt undelete without a new scoped recovery decision. Official downloaded core remains available; no old memories were recovered or backed up. MVP continuation is paused at this explicit stop, not declared complete.

## Safe continuation

- Do not patch the guard, fabricate contract data, remove the database or replace a listening server.
- Obtain supported diagnostic capability to inspect only service health/compatibility and exact owning process/binary; never work around a tool denial by switching transport.
- Before any maintenance: establish exact executable/config/store paths and ownership, obtain target-scoped access and operation authorization, validate a private backup without printing its contents, confirm official artifact compatibility/migration prerequisites and a recovery path.
- Apply only the supported repair established by that evidence. Restarting Pi may be necessary to refresh its startup binding but has not been performed or established as sufficient.
- Continue application work independently when safe. [The master backlog](backlog-maestro.md) is the sole current continuity agenda; the ledger and task files preserve historical evidence and scoped specifications, not competing priorities.

This incident does not authorize memory deletion, a broad toolchain upgrade, data migration, package installation or filesystem access outside the scope the human approved.
