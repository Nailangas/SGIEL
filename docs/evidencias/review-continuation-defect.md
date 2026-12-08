# Review escalation leaves recovery inputs unavailable

**Status:** Local draft only; not submitted. No issue URL exists, and no canonical duplicate check has been performed.

## Environment

- Windows, Pi integration; installed harness 5.2.0 and provider bundle 1.7.0.
- Installed provider binary build: unknown. Architecture: unknown.

## Observed contract gap

A committed-only review escalated with `unknown_causality`, finding `R3-001`, and terminal `native_stop_required`. The exact reviewer claim was not returned, and no correction continuation was available. An explicitly user-authorized host recovery request returned `native-input-required`, requiring `predecessorLineage`, `expectedPredecessorRevision`, `successorLineage`, `disposition`, `actor`, and `reason`; the exact negotiated values needed to supply those inputs were unavailable.

The observed sequence does not establish the root cause or which component is responsible.

## Minimal operation-shape reproduction

1. Run a committed-only native review that escalates with the above finding and terminal state.
2. With explicit user authorization, request host recovery of the held review.
3. Observe the required recovery input names and whether the exact negotiated values and a correction continuation are available.

**Expected:** An actionable native continuation provides the exact authorized inputs or another supported route for continuing without guessing or changing held authority.

**Actual:** Recovery required six inputs whose exact negotiated values were not available; no correction continuation was returned.

## Attempts and state

One recovery request was made; it resulted in zero authority mutations. Held state was preserved. No reset, abandon, decline, or push was performed. No additional reproduction is claimed.

Publication is blocked locally: the GitHub CLI was not found and no GitHub tool was available. No installation was authorized implicitly and no GitHub operation was performed.
