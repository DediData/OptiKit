# ADR-0062: Two-column card lists; module settings open in their own column

- Status: Accepted
- Date: 2027-01-02
- Requirements: R154
- Amends: ADR-0058 (decision 1 and its first consequence), the fluid card grid of R72 (shipped with ADR-0028, described in docs/FRONTEND.md)

## Context

Since R72 the admin card lists used an auto-fill grid (`minmax(min(100%, 280px), 1fr)`, larger minimums from 2200px), so a 1920px screen showed five module columns. ADR-0058 then made an open settings panel span the whole row of that grid: opening a module moved its card to a new full-width row and left a gap at the end of the previous row. The owner asked (2027-01-02) for the modules in two columns, for a module's settings to open under its card in the same column, and for one column on mobile.

A plain two-column grid does not meet "in the same column": a grid row is as tall as its tallest card, so an open panel would stretch the row and leave a gap under the card beside it. `grid-auto-flow: dense` fills gaps by reordering cards against the keyboard order. CSS multi-column layout (`columns: 2`) rebalances the columns whenever a card grows, so opening a panel would move cards from one column to the other.

## Decision

1. **Two columns at most.** Every `.optikit-cards` list (module cards, "Coming soon" catalogue cards, Features, Tools, About, Payment Gateways settings cards) has exactly two equal columns when the content area of the screen is at least 700px wide, otherwise one. No third column on very wide screens; the 2200px step and the `--optikit-card-min` / `--optikit-card-wide-min` variables are gone.
2. **Breakpoint by content width.** `.optikit` is a size container (`container: optikit / inline-size`) and the grid switches with `@container optikit (min-width: 700px)`, so the admin menu (expanded 160px, auto-folded 36px between 783px and 960px, collapsed by the user, hidden at 782px and below) is taken into account. 700px is below the narrowest content area WordPress gives at 783px with the folded menu (about 705px), so the layout switches once, at a window width of about 722px, and never flips back while the window grows: phones get one column, tablets and larger two. A threshold between about 705px and 885px would flip from two columns back to one at 783px or 961px, where WordPress shows a wider menu.
3. **Module lists: two independent column stacks.** In the category view (Modules tab) each group's grid holds two stacks (`.optikit-cards__stack`, flex columns). An open settings panel grows only its own stack; the cards in the other column do not move and no gap appears. The `is-expanded` full-row rule of ADR-0058 is removed (the class stays as a state hook).
4. **Order: column by column.** The first half of a group's visible cards (the extra one when the count is odd) goes into the first stack, the rest into the second, each in the original order. The list reads down the first column, then down the second (the first column is on the right in RTL, because the grid follows the writing direction). This is also the DOM and keyboard order, so Tab moves in the visual reading order, and on one column the two stacks follow each other so the order is exactly the original one. A row-by-row split (card 1 left, card 2 right, …) was rejected: with independent stacks its visual order (row by row) and its DOM order (column by column) differ. Groups and categories stay intact: every group has its own two stacks.
5. **Stable split.** Only the search box changes the split (it rebalances the visible cards, moving nodes only when the split changes); opening or closing a panel never moves a card to the other column. Balancing is by count, not by height, for that reason.
6. **Hidden stays hidden.** `.optikit [hidden] { display: none !important }`: cards set `display: flex`, which overrode the `hidden` attribute, so search updated the counts but left non-matching cards visible (found during this change).

## Consequences

- Wide screens show wider cards (two columns) instead of more columns; an open form has half the content width (at least about 340px) and keeps its 56rem maximum.
- Columns can end at different heights (cards differ in length, and open panels add height); that is accepted and expected.
- Requires CSS container queries (all browsers WordPress supports in 2027); a browser without them shows one column.
- Add-ons that call `ctx.categoryView()` get the stacks automatically; `options.gridClass` still adds its class to the grid.
