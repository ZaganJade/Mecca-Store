# Epic 13 Context: Promo and Attribution

<!-- Compiled from planning artifacts. Edit freely. Regenerate with compile-epic-context if planning docs change. -->

## Goal

Provide controlled promotion and campaign attribution. Owners and operational admins can manage item-discount and shipping-subsidy vouchers; checkout validates voucher eligibility and consumes quotas atomically; campaign parameters are preserved from session through the order so analytics can distinguish known sources from Direct/Unknown.

## Stories

- Story 13.1: Kelola Voucher
- Story 13.2: Validasi Voucher di Checkout
- Story 13.3: Atribusi Campaign

## Requirements & Constraints

- Voucher policies include type, integer-rupiah value/cap, minimum item subtotal before discounts and shipping, total and per-user quotas, effective period, and optional product/category targets. No target means the voucher applies to all products.
- Free-shipping subsidy is only granted through a `free_shipping` voucher and is capped per voucher; there is no automatic shipping subsidy. Agent-priced orders do not use retail vouchers.
- The default per-user quota is read from `promo.default_per_user_limit`; stacking limits come from `promo.max_vouchers` (fixture: at most one item voucher and one shipping voucher per order). Treat these as mutable settings, not constants.
- Checkout must revalidate the voucher and atomically consume quota so concurrent orders cannot oversubscribe it. Campaign parameters are written to the order when present; missing attribution is grouped as Direct/Unknown.
- Critical promotion changes are auditable. Security conventions require masked IP attribution in audit records; never store raw sensitive values.
- Promotion UI follows the mobile-first Inertia pattern and server-owned calculations; display formatted server values and provide loading, empty, error, and success states.

## Technical Decisions

- Keep voucher rules, state changes, and owned tables in Promotion. Cross-module access uses the owning module's Contracts; only Analytics may perform read-only cross-module Eloquent queries.
- Use integer rupiah, UTC timestamps in storage, and Asia/Jakarta for admin-entered/displayed periods. Validate on the server in both requests and actions; wrap critical multi-row changes and audit writes in transactions.
- Catalog owns product/category records and provides target lookups/options through a contract. Identity owns authorization policy; consumers depend on its public contract rather than Infrastructure classes.
- Represent user-visible pages with Inertia resources and matching TypeScript types.

## Cross-Story Dependencies

- Story 13.1 depends on Catalog story 2.1.
- Story 13.2 depends on voucher management (13.1) and checkout story 5.4.
- Story 13.3 depends on checkout story 5.4; its order attribution is later consumed by Analytics stories 14.1 and 14.3.
