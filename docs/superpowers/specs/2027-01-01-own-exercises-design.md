# Own exercises

**Status:** approved 2027-01-01. Closes G13 in `docs/USER-WORKFLOWS.md`. Where this and `docs/GYM.md`
disagree, GYM.md is right: this is a design record, accurate for the day it was written.

## Why

The catalogue holds 876 imported movements and has no Nordic curl or Bulgarian split squat. The training
spec promised "add the machine my gym has", the table has carried a `user_id` for it since September, and
every search and write already goes through `Exercise::availableTo()`. Nothing creates the row.

## Goal

A person whose movement is not in the catalogue can put it on a routine without leaving the routine, and
can later correct or remove it.

**Not in this:** pictures, instructions, sharing, sets measured in time or distance (a set is reps and
kilograms, so a timed plank still does not fit), merging two exercises. No migration.

## Approaches

| | What | Trade-off |
| --- | --- | --- |
| **A. In the routine picker — chosen** | Offered after a search, next to its results | Right where the need appears. No single list of your own exercises |
| B. A "My exercises" page | List, add, edit, delete | Easier to manage, but a new screen, and you leave the routine to use it |
| C. Claude only | One tool, no screen | Least work, no help to anyone not using Claude |

## The design

```
Search: nordic curl              [Search]
Nothing in the catalogue matches that.
+ Add "nordic curl" as your own

Name       [Nordic curl     ]
Equipment  [Body only    v  ]  optional
Sets [3]   Reps [10]
[Add to the routine]
```

- **Where.** The offer shows after any search, under the results too: "curl" has matches, and none of them
  is a Nordic curl. One press saves the exercise and its routine row together, or neither.
- **Who sees it.** Only that person. `availableTo()` already says so.
- **What it holds.** A name (up to 120 characters) and optional equipment, from the twelve kinds the
  catalogue uses.
- **Duplicates.** Same name, ignoring case and extra spaces, and same equipment, among what that person can
  see. Nothing is saved; the form says so and offers the existing one, keeping the sets and reps typed.
- **Editing.** On the exercise's history page, for your own only. Name and equipment. Past sessions show the
  new name, because they point at the exercise rather than copy it.
- **Deleting.** Same place, only when no routine holds it and no set was ever recorded against it. Otherwise
  the page says why it stays. An action taken off a loop is archived with its routine, so it still counts.
  No confirmation step: what goes is an unused name, which can be typed again.
- **Claude.** `add-own-exercise`, which creates the exercise only. Claude searches first and asks before
  adding. A duplicate returns the existing one, marked as such.
- **Refusals.** Somebody else's exercise is a 404, as everywhere in this module. A shared one is a 403: you
  can see it, and it is not yours to change.

**My call, not in the approved sketch:** picking one of your own exercises in the picker shows an **Edit**
link to its history page, and results mark it "yours". Without that link, an exercise that is in no routine
could not be reached, so it could never be deleted.
