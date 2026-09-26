# Companion F4.3 — the taxonomy

**Status:** approved in brainstorming, 25–26 Sep 2026. The third and last of the sub-projects F4 was
decomposed into; see the F4.1 spec's §2 for the decomposition. With it, the progression arc
(`2026-09-17-companion-progression-arc-design.md`) is complete. Where this document and
`docs/BLOB.md` disagree, BLOB.md is right — this is a design record, accurate for the day it was
written.

---

## 1. The one sentence

**A category is a behaviour. A name that changes nothing is not a category.**

F4.3 was named *"wearables migrating into the taxonomy"*. Measured, there was nothing to migrate: the
taxonomy described two things that do not exist, and the honest move is to stop it describing them.

## 2. What the taxonomy described, measured on `0354c2a`

Arc §5's table lists six categories. `config('companion.bag')` holds five; the sixth never arrived.
Grepping `app/`, `config/` and `resources/js/` for every place a category is branched on:

| Category | What branches on it | Verdict |
| --- | --- | --- |
| `material` | `capacity.carried` — `Companion.php:198,246`, `DropItem.php:54`, `StashItem.php:58`, `CompanionItemController.php:37`, `CompanionStashController.php:39`, `CompanionBag.php:175` | real |
| `container` | `Companion.php:171` sums its `capacity` | real |
| `structure` | `BuildItem.php:79` builds it once; `CompanionBag.php:162,620` keep it out of the bag's list | real |
| `tool` | **no category branch.** It is the thing a node's or recipe's `tool` key names (`config/companion.php:532,678`), and it stays out of capacity only by being absent from `carried` | real, but held by content, not code — see §4 G2 |
| `consumable` | **nothing.** Two occurrences in non-test code, both data: `config/companion.php:658` (rope) and `:833` (`carried`) | a second name for `material` |
| `wearable` | **not a `bag` category at all.** It appears in `config/companion.php` only inside comments (`:383`, `:631`). Wearables live in `item_types` (`:32`), granted by the ladder and its tail (`CompanionResolver::tailUnlocks()`), drawn from `SPRITE_ITEMS` (`sprite-items.tsx:134`) | a different system |

Categories are never stored. `companion_items` holds the item's name only — its migration's docblock
says a category written into a row would be a second copy of config's — so nothing below needs a
migration or a backfill.

## 3. Four readings, one chosen

**A — chosen. The taxonomy is a map of the bag's behaviour; wearables are declared a different
system.** Fold `consumable` into `material`. Record that arc §5's `wearable` row was describing
`item_types` all along. Guard the rule so it fails loudly.

**B — rejected. One catalogue, wearables inside it.** Shoes, scarf, hat and glasses as recipe-less
`bag` entries of category `wearable`, with `item_types` derived from them. It buys one dictionary and
makes the name-reuse guard structural. It costs a wearable exclusion at every iteration over `bag` —
`knowable()`, `recipes()`, `items()`, `movable`, the stash and drop filters — and each one missed is
exactly how a gift becomes buildable, droppable or stashable. F4.2's two Criticals lived at the seams
between tasks; this design would manufacture six seams, each guarding the gift track.

**C — rejected. Give every category a behaviour.** Invent something distinctive for `consumable`, and
list what Blob wears in the bag modal. New behaviour and a new surface, beyond "representation only"
(F4.1 §2), and a worn list beside a built list presents a gift as inventory next to purchases — the
transactional framing arc §2 keeps the gift track out of.

**D — ruled out. Wearables as `companion_items` rows.** Stores what is derived, which §3 of BLOB.md
forbids, and makes a gift an owned thing. Listed so nobody re-proposes it.

## 4. What changes

### Config

- `config/companion.php:658` — rope's `'category' => 'consumable'` becomes `'material'`.
- `config/companion.php:833` — `'carried' => ['material', 'consumable']` becomes `['material']`.
- The docblock above `bag` states the rule of §1 and says, in so many words, that a wearable is not a
  `bag` category and why (§3 B).

The payload's `category` for rope changes from `'consumable'` to `'material'`. Nothing on the client
branches on it (`companion.tsx:42` types it as `string`, and `resources/js/` never mentions
`consumable`). The type is not narrowed to a union: BLOB.md §11 trap 10 — a type is not a guard here.

### Fixtures

`tests/Feature/Companion/CompanionBagTest.php` authors `consumable` in local catalogues at lines 81,
663, 691, 721, 726 and 761, and mentions it in comments at 599 and 989. Each becomes `material`, and
each comment is reworded to match. Verify every line number against the live file before editing.

### Guards, all in `tests/Unit/Companion/CompanionContentTest.php`

Each carries the mutation that must redden it, and **every one is run**, not stated (BLOB.md §11
trap 1).

- **G1 — every category has a witness.** A closed map in the test, category → predicate:
  `material` ↦ in `carried`; `container` ↦ `capacity > 0` and a recipe (absorbing
  `test_every_container_raises_capacity`); `structure` ↦ a recipe, not carried, no `capacity`;
  `tool` ↦ named as a gate somewhere (G2). A `bag` category absent from the map fails with
  *"[x] has no behaviour of its own"*.
  *Mutations:* rope back to `consumable` with `carried` restored to `['material','consumable']` → red.
  A `'scarf' => ['category' => 'wearable', …]` entry → red (and the name-reuse guard with it).
- **G2 — every tool gates something.** The reverse of `test_every_tool_asked_for_exists_and_can_be_built`,
  which checks asked-for ⇒ tool but not tool ⇒ asked-for. A tool nothing asks for is a badge, not a
  mechanic.
  *Mutation:* delete `'tool' => 'handsaw'` from `planks` → red.
- **G3 — everything a recipe consumes is carried.** An ingredient must have been in the bag to be
  spent. This guards the **seam between the two config edits**: `carried` narrowed to `['material']`
  while rope is still `consumable` silently stops rope counting against capacity, and
  `CompanionBagTest::test_droppable_agrees_with_carried_for_every_category` stays green through it,
  because it reads the same config on both sides of its comparison.
  *Mutation:* apply exactly that half-edit → red.
- **G4 — the exact `carried` list.** `test_only_carried_categories_take_up_room` (`:202` today) asserts
  `['material']`.
  *Mutation:* restore `consumable` → red.

**Wearables need no new guard, and the plan runs the mutation that proves it.**
`test_the_bag_never_reuses_a_wearable_name` refuses a `bag` key named after one, and
`test_every_recipe_asks_for_items_that_exist` refuses a recipe asking for `scarf`, since `scarf` is
not in `bag`. *Mutation:* add `'scarf' => 1` to the crate's recipe → red. The four-type cap stays
with `CompanionLadderTest`, untouched.

### Not touched

No client code, no client test, no new prop (so `pages/companion.test.tsx` gains nothing to assert),
no new source file (so `CompanionVocabularyTest::sourceFiles()` is unchanged), no route, no migration,
no art. `item_types`, the ladder, the tail and `SPRITE_ITEMS` are untouched — the gift track is
protected by nothing touching it.

## 5. Docs

The arc spec is **not** edited: its §5 is the record of what was planned on 17 Sep, and BLOB.md
carries the correction. In `docs/BLOB.md`:

- **§4**, under the gift-track paragraph: the wearables' home is `item_types` and the ladder, never
  `bag`, structurally (see §10).
- **§8**, a new subsection *"The taxonomy: a category is a behaviour"*: §2's table reduced to the four
  surviving categories, the rule, the `consumable` fold, and the finding that arc §5's `wearable` row
  was describing `item_types` all along.
- **§8**, the "A tool takes no bag room" bullet: `['material', 'consumable']` → `['material']`.
- **§10**, two rulings:
  - **A category exists only if something branches on it** — a category nothing branches on is a
    label claiming a difference that is not there; rope carried a second name for three phases and
    nobody could say what it changed. Cost if wrong: the next behaviourless category arrives looking
    like a design decision.
  - **Wearables are never a `bag` category** — §3 B's argument. Cost if wrong: a purchasable scarf,
    and the one reward that is not a trade becoming one.
- **§12**: strike the `consumable` bullet as closed by F4.3; rewrite the F4 bullet to say F4.3 is done
  and the arc is complete, pointing here; keep "scarf, hat and glasses are still flat rects" open and
  add that it is its own phase needing art (the hat occludes, so an overlay cannot draw it) and that
  F4.3 left it alone deliberately.
- **§9** is unchanged: no file is added.

## 6. Size and shape

About two config lines, eight fixture lines, four guards and the docs. One batch, three tasks:

1. The guards, written first and run against today's config. G1 and G4 must fail on `0354c2a`, for
   the right reason. G2 and G3 pass today — today's config satisfies both — so each is proven by its
   mutation instead, run before task 2 starts.
2. The config and fixture edits that turn them green; the full PHP suite after.
3. The docs.

Then one review of the whole diff whose budget goes on running every mutation in §4 and on the seams
between tasks 1 and 2 — the half-edit G3 exists for is precisely a seam.

## 7. What would make this wrong

- If a later phase adds a `bag` category and G1 has to be widened without a line of code that branches
  on the new category, the rule has been bypassed rather than met.
- If any iteration over `bag` ever grows a wearable exclusion, reading B has arrived by the back door.
- If a wearable is ever priced, built, dropped or stashed, arc §4's gift track has been broken.
