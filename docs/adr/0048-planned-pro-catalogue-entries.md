# ADR-0048: Planned Pro catalogue entries and why a Pro card is locked

- Status: Accepted (amended by ADR-0049: with OptiKit Pro active no locked cards are shown at all; amended by ADR-0050: planned entries show only a compact "Coming soon" badge and stay listed while OptiKit Pro is active; six entries moved to the planned free modules)
- Date: 2026-12-29
- Amends: ADR-0002 / R69 (Pro catalogue cards); the metadata-only rule is unchanged
- Requirements: R103
- Number note: ADR-0047 and R100–R102 are reserved by the payment-forms work (1.14.0) in progress on another branch.

## Context

Owner bug report (2026-12-29 23:13): "I installed the optikit-pro plugin but the Pro modules are still disabled/locked!"

Reproduced with the released zips (OptiKit 1.13.1 + OptiKit Pro 1.4.0, fa_IR site): all ten Pro catalogue cards stay locked and say "Available in OptiKit Pro. Upgrade", the Pro tab says "OptiKit Pro 1.4.0 is active. Pro modules are listed below and appear on the Modules tab, where you turn them on" and lists every one as "Locked".

Root cause: the cards come from `pro-modules.php`, a catalogue of *planned* Pro modules (docs/ROADMAP.md, "Pro … planned"; R69). No OptiKit Pro version has ever implemented any of them: Pro's only module, Persian Date, moved to the free core in 1.7.0 / Pro 1.2.0 (Pro ADR-0012), and since Pro 1.2.0 `OptikitPro\Addon::MODULES` is empty. A card unlocks only when the add-on registers a module with the same id, so with Pro installed nothing can ever unlock. The core could not tell "not built yet" from "needs Pro", advertised unbuilt modules as purchasable, and its dashboard notice still promised "such as the Persian (Jalali) date", which is free since 1.7.0. Separately, Pro 1.3.0+ registers its modules only with a valid license (Pro ADR-0013), a second reason a real Pro module can stay locked that the core did not explain either.

Not the cause (checked): the core's module registration hook, `optikit_register_modules`, load order, the `optikit-pro` folder/slug and `Requires Plugins: optikit`, the scope rules (ADR-0044/0046: the cards are shown on Persian sites as intended) and the Pro updater/forced-update changes (Pro 1.3.0/1.4.0) all work.

## Decision

1. A catalogue entry may declare `'status' => 'planned'`: no released OptiKit Pro version includes the module yet. Every current entry is `planned`. When an OptiKit Pro release ships a module, the next core release removes the key (or sets `'available'`).
2. `Registry::locked_pro_modules()` adds `status` (`available` | `planned`) and `lock`, the reason the card is locked (`Registry::lock_reason()`):
   - `planned`: no OptiKit Pro version includes it. Card: clock icon, "Coming soon to OptiKit Pro. No OptiKit Pro version includes this module yet.", **no Upgrade link**; Pro tab status "Coming soon"; REST 403 `optikit_pro_planned`; WP-CLI status `planned`.
   - `addon`: OptiKit Pro is active (`Plugin::pro_active()`, ADR-0049) but did not register the module (license not active, Pro ADR-0013, or an older Pro). No card (ADR-0049 hides every locked card while Pro is active); REST 403 `optikit_pro_required` and WP-CLI say "OptiKit Pro has not turned this module on. Check the OptiKit Pro license, or update OptiKit Pro.".
   - `pro`: OptiKit Pro is not active. Unchanged ("Available in OptiKit Pro." + Upgrade link).
3. With OptiKit Pro active and no Pro module registered, the Pro tab says that this OptiKit Pro version does not add any module yet (ADR-0049 wording).
4. The dismissible Pro notice on the OptiKit screen appears only when at least one catalogue entry is `available` (never for planned-only catalogues) and no longer names a specific module.

## Consequences

- Owner and users see the truth: without OptiKit Pro every Pro card says "Coming soon"; with OptiKit Pro the cards are gone (ADR-0049), and they appear as real modules only when a Pro release implements them. Choosing and building the first real Pro modules remains open (Pro ROADMAP "New Pro modules: proposed, owner to choose"; four WooCommerce entries are on hold to move to the free core, R80).
- WordPress.org guideline 11 (upsells) is better respected: nothing that does not exist is advertised as purchasable.
- Pro needs no change; its license gate keeps working (explained by Pro's License tab and notice, and by the REST/CLI refusal texts).
- Releasing a Pro module needs two steps: the Pro release registering it, then a core release removing `status => planned` from its catalogue entry (the card already unlocks as soon as Pro registers the id, whatever the catalogue says).
