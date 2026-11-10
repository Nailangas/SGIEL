# Engram compatibility incident — bounded diagnosis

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

## Safe continuation

- Do not patch the guard, fabricate contract data, remove the database or replace a listening server.
- Obtain supported diagnostic capability to inspect only service health/compatibility and exact owning process/binary; never work around a tool denial by switching transport.
- Before any maintenance: establish exact executable/config/store paths and ownership, obtain target-scoped access and operation authorization, validate a private backup without printing its contents, confirm official artifact compatibility/migration prerequisites and a recovery path.
- Apply only the supported repair established by that evidence. Restarting Pi may be necessary to refresh its startup binding but has not been performed or established as sufficient.
- Continue application work independently when safe. `docs/implementation-ledger.md`, `odd/deferred-backlog.md` and task files are the current versioned continuity mechanism.

This incident does not authorize memory deletion, a broad toolchain upgrade, data migration, package installation or filesystem access outside the scope the human approved.
