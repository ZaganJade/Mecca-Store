---
title: 'Harden Story 13.1 voucher guardrails'
type: 'bugfix'
created: '2026-12-07'
status: 'done'
baseline_commit: 'c1024cb1ed90750a9d8883921c6e0b0ca8d680e2'
route: 'full'
route_source: 'auto'
review: 'thorough'
review_source: 'auto'
lenses_ran: ['guideline-boundaries', 'diff-bugs', 'context-security', 'acceptance-matrix']
review_loop_iteration: 0
context:
  - '{project-root}/AGENTS.md'
  - '{project-root}/_bmad-output/implementation-artifacts/epic-13-context.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Story 13.1 has three confirmed correctness/architecture gaps: default or retained per-user voucher quotas can exceed total quota after validation; voucher audit events omit masked client IP; and Promotion depends directly on Catalog Eloquent models and Identity Infrastructure.

**Approach:** Preserve existing voucher behavior while validating effective quotas, recording masked request IPs for critical mutations, and routing Catalog/Identity interactions through owner-owned Contracts. Keep Story 13.1 AC unchanged; set sprint status to `in-progress` while fixing, return it to `review` after verification, and keep DoD unchecked until evidence exists.

## Boundaries & Constraints

**Always:** Integer rupiah; quotas remain positive and `per_user_quota <= total_quota`; audit events retain actor/action/before-after and store only masked IP; target existence keeps current semantics while UI options remain active-only; all voucher and target writes remain atomic; request and action authorization stay consistent for owner/admin staff. During implementation set Story 13.1 to `in-progress`, then return to `review` after verified fixes; leave DoD unchecked.

**Never:** Change Story AC, widen Story 13.1 into checkout stacking/redemption, alter unrelated Promotion behavior, query Catalog models from Promotion, depend on Identity Infrastructure from Promotion, store raw IP, merge with a protection bypass, or force-push.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Create fallback exceeds total | `total_quota=2`, per-user quota null, configured default 3 | Reject; no voucher is persisted | Validation error on `per_user_quota` |
| Update retained quota exceeds new total | Existing per-user quota 3; update total to 2 and omit/null per-user quota | Reject; voucher and targets remain unchanged | Validation error on `per_user_quota` |
| Voucher mutation audit | Create/update/deactivate request from IPv4 client | Audit row has masked IP (`a.b.c.xxx`) | No raw IP stored |
| Target lookup | Existing inactive target or nonexistent ID | Existence follows existing semantics; options remain active-only; invalid ID rejected | Validation error on `targets` |

</frozen-after-approval>

## Code Map

- `app/Modules/Promotion/Domain/VoucherRules.php` -- shared quota invariant; preserve existing validation contract.
- `app/Modules/Promotion/Actions/CreateVoucher.php` and `UpdateVoucher.php` -- resolve effective quotas before validating.
- `app/Modules/Promotion/Actions/SetVoucherActive.php` -- critical state-change audit path.
- `app/Modules/Promotion/Actions/SyncVoucherTargets.php` -- currently queries Catalog directly.
- `app/Modules/Promotion/Http/Controllers/Admin/VoucherController.php` -- target option payloads and request IP propagation.
- `app/Modules/Promotion/Http/Requests/StoreVoucherRequest.php`, `UpdateVoucherRequest.php`, `routes/promotion.php` -- authorization contract consumers.
- `app/Modules/Catalog/Contracts/` and `Infrastructure/` -- owner-side read contract/adapter pattern; bind via `AppServiceProvider`.
- `app/Modules/Identity/Contracts/` and `Infrastructure/IdentityGates.php` -- expose stable authorization ability names without consumer Infrastructure imports.
- `app/Modules/Administration/Infrastructure/DatabaseAuditLog.php` -- fully redact IPv6 client addresses in shared audit masking.
- `tests/Feature/Promotion/VoucherManagementTest.php` -- voucher, quota, target edge cases, and masked-IP regressions.

## Tasks & Acceptance

**Execution:**
- [x] `app/Modules/Identity/Contracts/IdentityAbilities.php` -- publish the stable admin ability name and make Identity's gate registration reuse it -- prevent consumer coupling to Infrastructure.
- [x] `app/Modules/Catalog/Contracts/PromotionTargetCatalog.php`, `app/Modules/Catalog/Infrastructure/EloquentPromotionTargetCatalog.php`, `app/Providers/AppServiceProvider.php` -- expose and bind target existence/options reads -- keep Catalog table queries in Catalog.
- [x] `app/Modules/Promotion/Actions/SyncVoucherTargets.php`, `Http/Controllers/Admin/VoucherController.php`, `Http/Requests/StoreVoucherRequest.php`, `Http/Requests/UpdateVoucherRequest.php`, `routes/promotion.php`, and voucher actions -- consume contracts, validate resolved quotas, and pass request IP -- enforce module boundaries and SEC-11.
- [x] `tests/Feature/Promotion/VoucherManagementTest.php` -- add create/update quota and masked-IP regressions, retaining target and access coverage.
- [x] `app/Modules/Administration/Infrastructure/DatabaseAuditLog.php` -- fully redact IPv6 client addresses while preserving existing IPv4 masking -- satisfy masked-IP audit behavior for both address families.

**Acceptance Criteria:**
- Given a default or retained per-user quota that exceeds total quota, when a voucher is created or updated, then validation rejects the request and no invalid state is persisted.
- Given a critical voucher mutation, when its audit event is recorded, then the client IP is masked and present.
- Given Promotion needs target existence/options or staff authorization, when it serves the voucher flow, then it uses owner-owned Contracts and not Catalog Eloquent or Identity Infrastructure.

## Implementation Notes

- Added IdentityAbilities as the public gate-name contract; IdentityGates now reuses those values and Promotion consumers no longer import Identity Infrastructure.
- Added Catalog-owned PromotionTargetCatalog with Eloquent implementation for target existence and active option lists; Promotion no longer queries Product or Category directly.
- Create and update resolve effective per-user quotas before shared validation; create, update, and activation actions now receive request IP from the controller and pass it to AuditLog for masking.
- Added deterministic `withoutVite()` test setup and regressions for create/update quota bounds and masked IPs.
- DatabaseAuditLog now fully redacts valid IPv6 addresses; IPv4 masking remains unchanged.
- Matrix coverage verifies inactive existing targets are accepted but omitted from active options, and quota rejection preserves previously linked targets.
- Verification: VoucherManagementTest 12 passed (150 assertions); PHPStan no errors; Pint passes for changed PHP; TypeScript check/build pass (optional `fontaine` warning); BMAD readiness PASS and artifact tests 6/6 OK. Full Pest: 507 passed, 1 baseline failure because `.github/workflows/ci.yml` is absent. `vp check` reports 8 formatting issues in unrelated existing TS files.

## Spec Change Log

- 2026-12-07: User approved a temporary `review` → `in-progress` → `review` sprint-status transition to satisfy the implementation workflow; preserve the unchecked DoD and do not alter story AC.

## Review Triage Log

- medium / patch — `DatabaseAuditLog::maskIp`: IPv6 previously retained most of the address and masked only the last six characters; IPv6 is now fully redacted and `VoucherManagementTest` asserts the result.
- low / patch — target edge coverage: inactive existing targets and active-only option lists were not asserted; added a feature test for both behaviors.
- low / patch — failed quota update coverage: the matrix requires existing targets to remain unchanged; the quota rejection test now attaches a target and asserts preservation.

## Design Notes

Keep the target contract read-only and independent of Promotion enums; use distinct methods for existence and active option lists because current validation accepts existing inactive targets while the form only offers active targets. Keep authorization ability names in Identity's public contract and continue evaluating them through Laravel Gate.

## Verification

**Commands:**
- `php artisan test tests/Feature/Promotion/VoucherManagementTest.php` -- all voucher-management tests pass.
- `vendor/bin/phpstan analyse --memory-limit=1G` -- no static-analysis errors.
- `vendor/bin/pint --test <changed PHP paths>` -- changed PHP files pass formatting.
- `git diff --check` -- no whitespace errors.
- `php artisan test` -- run the full suite; report the existing missing `.github/workflows/ci.yml` failure separately if it remains.
