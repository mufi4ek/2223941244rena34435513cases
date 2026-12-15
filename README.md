# RenaCases implementation start

## Free collection release

The RenaCases catalog runs at `/cases` after activation. Administrators can create a draft with a category, built-in cover and two to twenty collectible names, then publish, pause or archive it. The catalog filters categories and sorts by date or popularity. A signed-in player gets one server-selected collectible per case. Repeated submissions return the existing result. The reveal animation uses that stored result. Older cases and collections continue to load; cases without a cover use the crate asset.

The supplied WebP artwork is bundled. The existing RenaCases Blade screens and styles consume it through a same-origin image route. The stock Cases SCSS, JavaScript and protected runtime are independent of this package.

This package begins with an independently authored reward-selection domain and a Flute 2 module manifest/provider following the working RenaShop package convention. It does not yet charge users, write opening rows, or grant prizes. Those effects must be composed later inside a Flute transaction and a retry-safe delivery outbox.

## Current domain slice

- `WeightedRewardSelector` filters disabled and exhausted rewards;
- weights are positive integers, accumulated with overflow checks;
- selection uses PHP's cryptographic `random_int()`;
- the chance preview uses the same eligibility rules as selection.

## Next implementation slices

1. Verify active Flute migration/entity conventions and create own `rena_cases_*` tables.
2. Build admin CRUD and public catalog using approved Blade template usage, adapting presentation to RENA.
3. Persist a versioned case and immutable reward-pool snapshot.
4. Add an opening service with per-user idempotency, limit locking, and Flute `Purchase::run()`.
5. Add typed reward adapters, an outbox, admin retry, and commit/reveal fairness records.

Until slices 1–5 exist, keep opening disabled in the module manifest/runtime configuration.
