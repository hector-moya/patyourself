# Companion F4.3 — the taxonomy — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

## VALUES A DECISION HAS OVERTAKEN — read these before the spec

The spec was verified against the live files while this plan was written. Where they differ, **this
list wins**:

1. **A third `consumable` site the spec missed:** `tests/Unit/Companion/CompanionContentTest.php:311`
   (docblock) and `:331` (`in_array($item['category'], ['material', 'consumable'], true)` inside
   `test_no_material_is_a_dead_end`). Task 2 fixes both.
2. **`test_every_container_raises_capacity` is KEPT, not absorbed into G1** as spec §4 says. CLAUDE.md
   forbids removing a test without the owner's approval. G1's container predicate duplicates it; that
   is accepted.
3. **`CompanionBagTest::test_droppable_agrees_with_carried_for_every_category` says "four categories"**
   in its docblock (`:988–989`) and in a comment (`:1007`). After the fold, `fibre` and `rope` are both
   `material`, so the held list covers three categories. Task 2 rewords both; the test's code is
   unchanged.
4. **`CompanionBagTest:721,726` are `knot`/`loop`, not rope** — an authored cycle. They become
   `material` like the rest; the test is about termination, not category.
5. **Line numbers below were read at `9990827`.** Verify each against the live file before editing —
   F4.2 shipped eleven falsified premises from a plan author who did not.

---

**Goal:** Make every `bag` category a behaviour: fold `consumable` into `material`, declare wearables a
separate system, and guard both.

**Architecture:** Config-only change plus content guards. Categories are never stored
(`companion_items` holds the item name), so there is no migration. Guards live in
`CompanionContentTest`, a pure read of `config/companion.php`.

**Tech Stack:** Laravel 13, PHPUnit 12, PHP 8.4.

**Spec:** `docs/superpowers/specs/2026-09-26-companion-f4.3-the-taxonomy-design.md`

## Global Constraints

- `docs/BLOB.md` takes precedence over every spec. The arc spec (`2026-09-17-…-arc-design.md`) is **not edited**.
- No client code, no client test, no route, no migration, no new source file, no art.
- `item_types`, `ladder`, `tail` and `SPRITE_ITEMS` are **not touched**.
- `config/companion.php` is scanned by `CompanionVocabularyTest`: no `streak`, `congratulation`, `well done`, `completion rate`, `percent`, `points` (substring — *appoints* trips it), `level up`, `lonely`, `hungry`, `misses you`, `neglect`, `cooldown`.
- `docs/BLOB.md` is NOT on the vocabulary list and must stay off it.
- After any PHP edit: `vendor/bin/pint --dirty --format agent`.
- Never run `npm run format` or `npm run lint`.
- Worktree is bootstrapped (`vendor/`, `.env`, `public/build`, passport keys). Never symlink `vendor/`.
- Suites: `php artisan test --compact` (baseline on main: 1438 PHP). Client suite (761) is untouched by this plan and need not be run except in the final review.
- Commits end with `Co-Authored-By: Claude Opus 5.5 (1M context) <noreply@anthropic.com>`.

## File map

| File | Change | Task |
| --- | --- | --- |
| `tests/Unit/Companion/CompanionContentTest.php` | add G1, G2, G3; tighten G4; extract `toolsAskedFor()` | 1, 2 |
| `config/companion.php` | rope → `material`; `carried` → `['material']`; `bag` docblock | 2 |
| `tests/Feature/Companion/CompanionBagTest.php` | 6 fixture lines + 3 comments | 2 |
| `docs/BLOB.md` | §4, §8, §10, §12 | 3 |

---

### Task 1: The guards, written against today's config

**Files:**
- Modify: `tests/Unit/Companion/CompanionContentTest.php`

**Interfaces:**
- Produces: `private function toolsAskedFor(array $config): array` returning `array<string, string>` (tool name ⇒ `"node x"` / `"recipe y"`), used by G1, G2 and the existing `test_every_tool_asked_for_exists_and_can_be_built`.
- Produces: test names `test_every_category_has_a_behaviour_of_its_own` (G1), `test_every_tool_gates_something` (G2), `test_everything_a_recipe_spends_is_carried` (G3). Task 2 and the final review refer to them by these names.

- [ ] **Step 1: Extract `toolsAskedFor()` and refactor the existing test onto it**

Add below `config()`:

```php
    /**
     * Every tool a node or a recipe names as its gate, keyed by the tool, with
     * who asked for it. One reading, shared by the guard that says an asked-for
     * thing is a tool and the guard that says a tool is asked for.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, string>
     */
    private function toolsAskedFor(array $config): array
    {
        $asked = [];

        foreach ($config['nodes'] as $name => $node) {
            if (isset($node['tool'])) {
                $asked[$node['tool']] = "node {$name}";
            }
        }

        foreach ($config['bag'] as $name => $item) {
            if (isset($item['tool'])) {
                $asked[$item['tool']] = "recipe {$name}";
            }
        }

        return $asked;
    }
```

In `test_every_tool_asked_for_exists_and_can_be_built`, replace the two `foreach` loops that build
`$asked` (and the `$asked = [];` line) with:

```php
        $asked = $this->toolsAskedFor($config);
```

Leave the rest of that test untouched.

- [ ] **Step 2: Run the refactored test — it must still pass**

Run: `php artisan test --compact --filter=test_every_tool_asked_for_exists_and_can_be_built`
Expected: PASS (1 test).

- [ ] **Step 3: Add G1, G2, G3**

Add after `test_a_tool_is_never_a_carried_category`:

```php
    /**
     * A category is a behaviour. Each one here is witnessed by the thing that
     * makes it different from the others; a category with no entry in this map
     * is a name claiming a difference that is not there.
     *
     * That is how rope spent three phases as a `consumable` that nothing
     * branched on. Adding a category means adding the code that treats it
     * differently AND its witness here — widening this map without the code is
     * the rule bypassed, not met.
     *
     * A wearable is deliberately absent. Wearables are the gift track's, in
     * `item_types`; one in `bag` would be a gift every read of the bag has to
     * remember to exclude, and the read that forgets sells it.
     */
    public function test_every_category_has_a_behaviour_of_its_own(): void
    {
        $config = $this->config();
        $carried = $config['capacity']['carried'];
        $gates = $this->toolsAskedFor($config);

        /** @var array<string, callable(string, array<string, mixed>): bool> $witness */
        $witness = [
            'material' => static fn (string $name, array $item): bool => in_array($item['category'], $carried, true),
            'container' => static fn (string $name, array $item): bool => ($item['capacity'] ?? 0) > 0
                && ($item['recipe'] ?? []) !== [],
            'structure' => static fn (string $name, array $item): bool => ($item['recipe'] ?? []) !== []
                && ! in_array($item['category'], $carried, true)
                && ! array_key_exists('capacity', $item),
            'tool' => static fn (string $name, array $item): bool => array_key_exists($name, $gates),
        ];

        foreach ($config['bag'] as $name => $item) {
            $category = (string) $item['category'];

            $this->assertArrayHasKey($category, $witness, "[{$category}] has no behaviour of its own");
            $this->assertTrue($witness[$category]($name, $item), "[{$name}] is a {$category} that does nothing a {$category} does");
        }
    }

    /**
     * The reverse of the guard above it: a tool nothing asks for is a badge, not
     * a mechanic. F2's rule is that a node gates on skill + tool and a recipe on
     * tool alone — a tool is only a tool because something is gated on it.
     */
    public function test_every_tool_gates_something(): void
    {
        $config = $this->config();
        $gates = $this->toolsAskedFor($config);

        foreach ($config['bag'] as $name => $item) {
            if ($item['category'] !== 'tool') {
                continue;
            }

            $this->assertArrayHasKey($name, $gates, "[{$name}] is a tool that nothing is gated on");
        }
    }

    /**
     * An ingredient must have been in the bag to be spent. A recipe reaches into
     * the bag alone, so a thing it spends that the bag never counts would be
     * spent from nowhere, and would never have cost Blob room to hold.
     *
     * This is the guard on the seam between the two edits F4.3 made: narrowing
     * `carried` without re-categorising rope leaves rope silently uncounted, and
     * the droppable-agrees-with-carried feature test cannot see it — it reads
     * the same config on both sides of its comparison.
     */
    public function test_everything_a_recipe_spends_is_carried(): void
    {
        $config = $this->config();
        $carried = $config['capacity']['carried'];

        foreach ($config['bag'] as $name => $item) {
            foreach (array_keys($item['recipe'] ?? []) as $ingredient) {
                $this->assertContains(
                    $config['bag'][$ingredient]['category'],
                    $carried,
                    "[{$name}] spends [{$ingredient}], which the bag never carries",
                );
            }
        }
    }
```

- [ ] **Step 4: Tighten G4**

In `test_only_carried_categories_take_up_room` (`:202` at `9990827`), change

```php
        $this->assertSame(['material', 'consumable'], $config['capacity']['carried']);
```

to

```php
        $this->assertSame(['material'], $config['capacity']['carried']);
```

- [ ] **Step 5: Run the file — exactly two failures, for the right reasons**

Run: `php artisan test --compact tests/Unit/Companion/CompanionContentTest.php`

Expected: exactly 2 failures.
- `test_every_category_has_a_behaviour_of_its_own` — message `[consumable] has no behaviour of its own`.
- `test_only_carried_categories_take_up_room` — `['material']` vs `['material', 'consumable']`.

G2 and G3 **pass** today (today's config satisfies both). Any other failure, or a different message,
is a defect in this task — stop and report.

- [ ] **Step 6: Prove G2 and G3 by mutation, then revert**

These do not fail today, so they are proven by breaking the config on purpose. Run each, record the
result, and `git checkout config/companion.php` after each.

| # | Mutation to `config/companion.php` | Run | Expected |
| --- | --- | --- | --- |
| M-G2 | delete `'tool' => 'handsaw',` from `planks` (`:678`) | `--filter=test_every_tool_gates_something` | FAIL: `[handsaw] is a tool that nothing is gated on` |
| M-G3 | change `:833` to `'carried' => ['material'],`, leaving rope `consumable` | `--filter=test_everything_a_recipe_spends_is_carried` | FAIL: `[axe] spends [rope], which the bag never carries` |

After both: `git diff --stat config/companion.php` must print nothing.

- [ ] **Step 7: Pint, then commit (red on purpose)**

```bash
vendor/bin/pint --dirty --format agent
git add tests/Unit/Companion/CompanionContentTest.php
git commit -m "test(companion): a category must be a behaviour

G1 witnesses each bag category by what makes it different, G2 requires
every tool to gate something, G3 requires everything a recipe spends to
be carried, and G4 pins carried to ['material']. G1 and G4 are red until
consumable is folded into material, deliberately.

Co-Authored-By: Claude Opus 5.5 (1M context) <noreply@anthropic.com>"
```

Report in the task summary: the two failure messages from Step 5, and the two mutation results from
Step 6, verbatim.

---

### Task 2: Fold `consumable` into `material`

**Files:**
- Modify: `config/companion.php:621-650` (docblock), `:658`, `:833`
- Modify: `tests/Unit/Companion/CompanionContentTest.php:311`, `:331`
- Modify: `tests/Feature/Companion/CompanionBagTest.php:81, 599, 663, 691, 721, 726, 761, 988–989, 1007`

**Interfaces:**
- Consumes: Task 1's four guards by name (see Task 1 Interfaces).
- Produces: `config('companion.capacity.carried') === ['material']`; `config('companion.bag.rope.category') === 'material'`. Task 3's docs state both.

- [ ] **Step 1: The config**

`config/companion.php:658`:

```php
            'category' => 'material',
```

`config/companion.php:833`:

```php
        'carried' => ['material'],
```

In the `bag` docblock, directly after the paragraph ending `wearable's name — CompanionContentTest guards that.` (`:631`), insert:

```php
    |
    | A CATEGORY IS A BEHAVIOUR. Each one here is something the code branches
    | on: a `material` is carried, a `container` raises capacity, a
    | `structure` is built once and stands in the clearing, a `tool` is the
    | gate a node or a recipe names. A name that changes nothing is not a
    | category — rope was a `consumable` for three phases and nothing could
    | say what that changed, so it is a material. CompanionContentTest refuses
    | a category with no behaviour of its own.
    |
    | A wearable is NOT a category here, and never becomes one. The gift track
    | — `item_types`, the ladder and its tail — hands wearables out from the
    | record. In this list, every read of it (what is knowable, buildable,
    | droppable, stashable) would need to exclude them, and the one read that
    | forgot would sell a gift.
```

- [ ] **Step 2: Run the content test — all green**

Run: `php artisan test --compact tests/Unit/Companion/CompanionContentTest.php`
Expected: PASS, 0 failures.

- [ ] **Step 3: `CompanionContentTest` — the dead-end test's hard-coded list**

`:331` — replace

```php
            if (! in_array($item['category'], ['material', 'consumable'], true)) {
```

with

```php
            if (! in_array($item['category'], $config['capacity']['carried'], true)) {
```

`:311` — in the docblock, change `material or consumable nothing consumes` to `carried thing nothing consumes`.

- [ ] **Step 4: `CompanionBagTest` fixtures**

At each of `:81`, `:663`, `:691`, `:721`, `:726`: `'category' => 'consumable',` → `'category' => 'material',`.

At `:761`: `'rope' => ['category' => 'consumable', …]` → `'rope' => ['category' => 'material', …]`.

At `:599`, replace

```php
        // (`category` can now be `tool` as well as `consumable`) would go
```

with

```php
        // (`category` can now be `tool` as well as `material`) would go
```

At `:988–989`, replace

```php
     * Covers all four categories on one companion, including `rope` — the
     * consumable, which no other case here asserts `droppable` for.
```

with

```php
     * Covers every category a held row can have on one companion, including
     * `rope` — a built material, which no other case here asserts
     * `droppable` for.
```

At `:1007`, replace

```php
        // One of each of the four categories, and exactly one each:
```

with

```php
        // One of each of four items, and exactly one each:
```

Then confirm nothing is left:

Run: `grep -rn consumable app config resources/js tests`
Expected: no output.

- [ ] **Step 5: Run the touched files, then the full PHP suite**

Run: `php artisan test --compact tests/Unit/Companion tests/Feature/Companion`
Expected: PASS.

Run: `php artisan test --compact`
Expected: PASS; test count = main's 1438 + 3 (G1, G2, G3). Report the actual count and assertion count.

- [ ] **Step 6: Run the spec's mutations against the finished config, then revert each**

`git checkout config/companion.php` after each row; `git diff --stat config/companion.php` must be empty at the end.

| # | Mutation | Run | Expected |
| --- | --- | --- | --- |
| M1 | rope `'category' => 'consumable'` AND `carried` `['material', 'consumable']` | `CompanionContentTest.php` | FAIL in `test_every_category_has_a_behaviour_of_its_own` (`[consumable] has no behaviour of its own`) and `test_only_carried_categories_take_up_room` |
| M2 | add `'scarf' => ['category' => 'wearable', 'label' => 'scarf'],` to `bag` | `CompanionContentTest.php` | FAIL in G1 (`[wearable] has no behaviour of its own`) AND `test_the_bag_never_reuses_a_wearable_name` |
| M3 | delete `'tool' => 'handsaw',` from `planks` | `--filter=test_every_tool_gates_something` | FAIL |
| M4 | rope back to `'consumable'`, `carried` left as `['material']` (the half-edit) | `CompanionContentTest.php` | FAIL in G3 (`[axe] spends [rope]…`) — G1 fails too; record both |
| M5 | add `'scarf' => 1` to `crate`'s recipe | `--filter=test_every_recipe_asks_for_items_that_exist` | FAIL: `crate needs an item that does not exist` |

Report each result verbatim. A mutation that stays green is a finding — stop and report it; do not
edit the guard to make it red.

- [ ] **Step 7: Pint, then commit**

```bash
vendor/bin/pint --dirty --format agent
git add config/companion.php tests/Unit/Companion/CompanionContentTest.php tests/Feature/Companion/CompanionBagTest.php
git commit -m "refactor(companion): rope is a material

consumable was a second name for material: nothing branched on it. Fold
it, narrow carried to ['material'], and state in the bag docblock that a
category is a behaviour and a wearable is never one.

Co-Authored-By: Claude Opus 5.5 (1M context) <noreply@anthropic.com>"
```

---

### Task 3: BLOB.md

**Files:**
- Modify: `docs/BLOB.md` — §4 (after `:124`), §8 (`:532`, and a new subsection before `## 9.` at `:645`), §10 (after `:751`), §12 (`:853–860`, `:946–947`, `:975–979`)

**Interfaces:**
- Consumes: Task 2's `carried === ['material']`, rope `material`; Task 1's test names.

Verify every anchor line below against the live file first. Do **not** add `docs/BLOB.md` to `CompanionVocabularyTest::sourceFiles()`.

- [ ] **Step 1: §4 — where wearables live**

After the paragraph ending `see §8.` (`:124`), insert a blank line and:

```markdown
**The wearables' home is `item_types` and this ladder, never `config('companion.bag')`.** That is
structural, not an oversight: the bag is the bought track, and a wearable in it would be a gift every
read of the bag had to remember to exclude. §10 has the ruling.
```

- [ ] **Step 2: §8 — the `carried` value**

At `:532`, replace ``capacity.carried` stays `['material', 'consumable']`;`` with ``capacity.carried` is `['material']`;``.

- [ ] **Step 3: §8 — a new subsection, the last one before `## 9. Where everything lives`**

```markdown
### The taxonomy: a category is a behaviour

F4.3 was named *"wearables migrating into the taxonomy"*. Measured, the taxonomy in arc §5 described
two things that did not exist, and nothing needed migrating. **A category in `bag` exists only if
something branches on it** — code, or a content guard standing in for a rule the code keeps by
omission:

| Category | What makes it different |
| --- | --- |
| `material` | in `capacity.carried`: takes room, can be dropped, stashed, spent |
| `container` | its `capacity` is summed into the bag's (`Companion::capacity()`) |
| `structure` | built once and kept out of the bag's list (`BuildItem`, `CompanionBag`) |
| `tool` | the gate a node's or a recipe's `tool` key names; on the belt, never carried |

**`consumable` is gone.** It was a second name for `material` — it occurred twice in non-test code,
both as data, and nothing branched on it. Rope is a material. Categories are never stored, so the fold
needed no migration: only the payload's `category` string for rope changed, and nothing on the client
reads it.

**`wearable` never was a `bag` category.** Arc §5's row describes `item_types`, the ladder and the
tail — a different system, the gift track, and it stays one (§10).

`CompanionContentTest` holds it: `test_every_category_has_a_behaviour_of_its_own` witnesses each
category by what makes it different and fails on one it has no witness for;
`test_every_tool_gates_something` is the reverse of the older asked-for-is-a-tool guard;
`test_everything_a_recipe_spends_is_carried` guards the seam where `carried` could narrow without the
item it drops being re-categorised — a half-edit the droppable feature test cannot see, since it reads
the same config on both sides.
```

- [ ] **Step 4: §10 — two rulings, appended as the last two rows of the table**

```markdown
| **A category exists only if something branches on it** | A category nothing branches on is a label claiming a difference that is not there. Rope was a `consumable` for three phases and nobody could say what that changed. `test_every_category_has_a_behaviour_of_its_own` refuses one with no witness — and widening its map without code that treats the new category differently is the rule bypassed, not met. | The next behaviourless category arrives looking like a design decision, and every reader after has to rediscover that it means nothing. |
| **Wearables are never a `bag` category** | Every read of `bag` — `knowable()`, `recipes()`, `items()`, `movable()`, the stash and drop filters — would need a wearable exclusion, and each one missed is a gift that can be built, dropped or stashed. Arc §4's gift track is held by the two systems being apart, not by remembering six exclusions. `test_the_bag_never_reuses_a_wearable_name` and G1 both redden on one. | A purchasable scarf, and the one reward that is not a trade becoming one. |
```

- [ ] **Step 5: §12**

Replace the F4 bullet (`:853–860`, beginning `- **F4 is three sub-projects, not one.**`) with:

```markdown
- **The progression arc is complete.** F1 (the bag), F2 (the tools), F3 (the shelter's economy), F3.5
  (the shelter drawn), F3.6 (the nodes drawn) and F4's three sub-projects — **F4.1, the stash**,
  **F4.2, consumption proper**, and **F4.3, the taxonomy** — are built. The arc's reasoning lives in
  `docs/superpowers/specs/2026-09-17-companion-progression-arc-design.md`; each phase's own decisions
  live in its spec beside it, F4.3's in `2026-09-26-companion-f4.3-the-taxonomy-design.md`. Anything
  further is a new phase with its own brainstorm, not a remainder of this one.
```

Replace the flat-rects bullet (`:946–947`) with:

```markdown
- **Scarf, hat and glasses are still flat rects.** The worn-item pipeline in §7 covers them — except the
  hat, which occludes and therefore needs a different answer. This is its own phase and needs art;
  F4.3 was representation only and left it alone deliberately.
```

Replace the `consumable` bullet (`:975–979`, beginning `- **`consumable` is a category with no behaviour.**`) with:

```markdown
- ~~`consumable` is a category with no behaviour.~~ **Closed by F4.3**: folded into `material`, and
  `CompanionContentTest` now refuses any category without a behaviour of its own — see §8's taxonomy
  and §10.
```

- [ ] **Step 6: Check the doc says nothing false**

Run: `grep -n "consumable" docs/BLOB.md`
Expected: only lines inside the new §8 subsection, the §10 ruling, and the struck §12 bullet — each
describing the fold, none stating `consumable` is a live category.

Run: `grep -n "F4.3 is not designed" docs/BLOB.md`
Expected: no output.

- [ ] **Step 7: Commit**

```bash
git add docs/BLOB.md
git commit -m "docs(companion): the taxonomy is a map of behaviour, and the arc is done

Record the consumable fold, that wearables were never a bag category,
two rulings that hold both, and close F4 in §12.

Co-Authored-By: Claude Opus 5.5 (1M context) <noreply@anthropic.com>"
```

---

## Final review (the batch boundary)

One reviewer, the whole diff `main..HEAD`. Budget goes to:

1. **Re-run every mutation** in Task 1 Step 6 and Task 2 Step 6 independently — do not trust the
   implementers' reports. Record each result.
2. **The seam between Tasks 1 and 2:** at the Task 1 commit, G1 and G4 were red and nothing else; at
   the Task 2 commit, everything is green. Check out each commit and confirm
   (`git checkout <sha> -- . && php artisan test --compact tests/Unit/Companion/CompanionContentTest.php`, then restore).
3. **The seam between Tasks 2 and 3:** every claim in the BLOB.md diff about config or tests is true
   of the Task 2 tree — test names exist, `carried` is `['material']`, `grep -rn consumable app config resources/js tests` is empty.
4. Full suites: `php artisan test --compact` and `npm test` (the client suite should be unchanged at 761).
