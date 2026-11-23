# PatYourSelf — UAT checklist

Manual acceptance tests for the web app, written from a blind first-run
walkthrough (2026-11-23/24): a brand-new user, no prior knowledge, finding
their way in from the landing page. Run them before a release, or after any
change to onboarding, loops, Today or settings.

**How to use it.** Work top to bottom — later sections assume the account
and loop the earlier ones create. Tick `Pass`, or write what you saw in
`Notes`. Anything that leaves the tester unsure what to do next is a fail even
if nothing errors: the point of the walkthrough was that a confusing screen is
a bug.

**Provenance column.**

- **Walked** — performed in the browser during the 2026-11-23/24 walkthrough.
- **Code** — expected result taken from the UI code; not yet walked by hand.
  Treat the first run of these as exploratory.

## Setup

| | |
|---|---|
| Local URL | `https://patyourself.test` (served by Herd — never `php artisan serve`) |
| Assets | `npm run dev` running, or a fresh `npm run build` (never with `sudo`) |
| Mail, local | `MAIL_MAILER=log` — verification emails land in `storage/logs/laravel.log`. Pull the link with: `grep -o 'https\?://[^ "<>]*email/verify/[^ "<>]*' storage/logs/laravel.log \| tail -1 \| sed 's/&amp;/\&/g'` |
| Standing test account | `ux-tester-1123@example.com` / `UxTester!2026pass` (local DB only, owns the "Morning pages" loop) |
| Fresh account | For section 1–2, register a new address each run (e.g. `uat-YYYYMMDD@example.com`) so the first-run screens appear |

---

## 1. Landing and sign-up

| ID | Steps | Expected | Prov. | Pass | Notes |
|---|---|---|---|---|---|
| 1.1 | Open `/` logged out | Hero "Evidence, not willpower."; buttons **Get started** and **I already have an account**; "How it works" explains cue → craving → response → reward | Walked | ☐ | |
| 1.2 | Click **Get started** | Register page "Create an account" with Name, Email address, Password, Confirm password | Walked | ☐ | |
| 1.3 | Submit with mismatched passwords | Inline error on the password field; no account created | Code | ☐ | |
| 1.4 | Submit valid details | Lands on "Email verification — Please verify your email address…", with **Resend verification email** and **Log out** | Walked | ☐ | |
| 1.5 | Open the verification link (local: from the log) | Signed in, lands on **Today** | Walked | ☐ | |
| 1.6 | Log out, then **Log in** with the same details | Lands on Today | Code | ☐ | |

## 2. First run — a new account with no loops

| ID | Steps | Expected | Prov. | Pass | Notes |
|---|---|---|---|---|---|
| 2.1 | Land on **Today** with a fresh account | "Start with one loop" block with a sentence on cue/craving/response/reward and a **Create your first loop** button. *Not* the bare "Nothing due today." | Walked¹ | ☐ | |
| 2.2 | Open **Loops** | "No loops yet", a one-line definition of a loop, **Create your first loop** button, a "PatYourSelf connector" link underneath, and a **New loop** button in the header | Walked | ☐ | |
| 2.3 | Click the "PatYourSelf connector" link | Opens Settings → Claude connector | Code | ☐ | |
| 2.4 | Open **Progress** | "No active loops yet. Progress shows up here once a loop is running." with **Create a loop**, **View your loops** and the connector link | Walked¹ | ☐ | |
| 2.5 | Open **Companion** | "Blob turns up once there is something in the record. Log an outcome — any outcome — and it arrives." | Walked | ☐ | |
| 2.6 | Open **Inbox** | "No cues yet — When an action's time arrives, it'll show up here." | Walked | ☐ | |
| 2.7 | At any point in 2.1–2.6, ask: *do I know what to do next?* | Yes — every empty screen offers a next step | Walked | ☐ | |

¹ Walked before the first-run fixes; re-walk once against the new copy.

## 3. Create a loop in the app

Start from **Loops → Create your first loop** (or **New loop**). Page title
"New loop".

| ID | Steps | Expected | Prov. | Pass | Notes |
|---|---|---|---|---|---|
| 3.1 | Read the form without filling it | Four sections: The loop, The chain, The first experiment, The first action. Each chain stage has a one-line hint matching the landing page | Walked | ☐ | |
| 3.2 | Click **Create loop** with everything empty | Browser blocks submit on the required fields (title, cue, craving, response, reward, "What will you try?", action "What to do", time) | Code | ☐ | |
| 3.3 | Fill: title "Morning pages", **Build**; cue "Coffee finishes brewing"; craving "A clear head before the day starts"; response "Scroll my phone instead of writing"; reward "Feeling caught up"; intervene at **Cue**; try "Leave the notebook open on the coffee machine"; action "Write one page", **At a time**, 07:30, **Daily**. Click **Create loop** | Lands on the new loop's page: badges **Build** · **Active**; experiment card **v1 · Cue**, "Day 0 · open-ended" and the approach text; under Actions "Write one page — daily from {today} at 07:30" | Walked | ☐ | |
| 3.4 | Go to **Today** | The action appears on the timeline at 07:30 with the loop name and "Tap to record". Header shows "0 recorded · 1 left" | Walked | ☐ | |
| 3.5 | Go to **Loops** | Card "Morning pages" under "Running now", chain with Cue highlighted, "build · v1 · day 0 · open-ended", footer "The record · nothing logged yet" | Code | ☐ | |
| 3.6 | New loop, set **When** to **After something else** | Time and How often disappear; "After what" appears with a hint. Create with anchor "After I pour my coffee" → loop page shows the action anchored to it | Code | ☐ | |
| 3.7 | New loop, untick **Schedule it now** | Action fields disappear. Create → loop page has v1 and **no** action; an action can be added from **Add an action** | Code | ☐ | |
| 3.8 | New loop, choose **Break** | Loop page badge reads **Break** | Code | ☐ | |
| 3.9 | Back arrow on the New loop page | Returns to Loops without creating anything | Code | ☐ | |

## 4. The loop page

On the loop created in 3.3.

| ID | Steps | Expected | Prov. | Pass | Notes |
|---|---|---|---|---|---|
| 4.1 | Open the loop | Sections in order: badges, experiment card, Actions, collapsed **Habit anatomy** (the chain), The record link ("Nothing logged yet"), collapsed **Loop settings** | Walked | ☐ | |
| 4.2 | Expand **Habit anatomy** | The four stages with your words; the Cue stage marked "strategy acts here" | Walked | ☐ | |
| 4.3 | Actions → **Edit** on "Write one page", change the time, save | The cadence line updates | Code | ☐ | |
| 4.4 | Expand **Add an action**, add a second action | It appears in the Actions list | Code | ☐ | |
| 4.5 | **Retire** an action | It leaves the list; "Retiring an action stops it running. Everything it recorded is kept." | Code | ☐ | |
| 4.6 | Expand **Loop settings → Start the next experiment**; pick a different point, write an approach, keep the cadence, submit | Experiment card becomes **v2**; the timeline lists v1 as superseded | Code | ☐ | |
| 4.7 | **Loop settings → Recording**, pick a workflow, **Save** | Choice persists on reload; "Nothing extra" stays the default for plain loops | Code | ☐ | |

> Known false alarm: the Herd preview's screenshot tool draws the contents of
> the collapsed sections on top of each other. Judge 4.1 in a real browser.

## 5. Logging an outcome (Today)

Needs an action that is due today (3.3 or 3.6).

| ID | Steps | Expected | Prov. | Pass | Notes |
|---|---|---|---|---|---|
| 5.1 | On Today, tap the open occasion | It expands: "What happened?" with **Did it**, **Did not hold**, **Never happened** | Code | ☐ | |
| 5.2 | Choose **Did it**, optionally add a note, **Log it** | Row stays on the rail marked as recorded; tally moves to "1 recorded · 0 left"; "Everything today has an answer. Nothing else is owed." | Code | ☐ | |
| 5.3 | On another occasion choose **Did not hold** | "What got in the way?" appears with one-tap reasons (Forgot in the moment, Too tired, No time, Not near the cue, Someone else decided, Chose not to) and the note box | Code | ☐ | |
| 5.4 | Choose **Never happened** | No reason is asked for | Code | ☐ | |
| 5.5 | After the first outcome, open **Companion** | Blob is present (no longer the "turns up once…" message) | Code | ☐ | |
| 5.6 | Open **Progress** | A card for the loop with its strip and rate; skipped occasions are reported as excluded, not failures | Code | ☐ | |
| 5.7 | Open **Loops → The record** for the loop | Every occasion with its outcome and the words written at the time | Code | ☐ | |

## 6. Catch up and verdicts

| ID | Steps | Expected | Prov. | Pass | Notes |
|---|---|---|---|---|---|
| 6.1 | Leave an occasion unanswered past its day, open **Loops → Catch up** | It is listed and still loggable; with nothing pending, "Nothing waiting to be logged." | Code | ☐ | |
| 6.2 | Start an experiment with "Review it after (days)" set, let it run past that | Today shows "Ready for a verdict"; the loop card says "ready for a verdict" with **Give it a verdict** | Code | ☐ | |
| 6.3 | Give the verdict, with a reason in your own words | The version is concluded and the record keeps the reason | Code | ☐ | |

## 7. Settings

| ID | Steps | Expected | Prov. | Pass | Notes |
|---|---|---|---|---|---|
| 7.1 | Open **Settings** | Nav lists Profile, Security, Notifications, Timezone, Appearance, Your record, **Claude connector** | Walked | ☐ | |
| 7.2 | **Profile**: change the name, **Save** | Name persists after reload | Code | ☐ | |
| 7.3 | **Security** | First asks to confirm the password (or a passkey); then shows Update password, Two-factor authentication, Passkeys | Walked | ☐ | |
| 7.4 | **Timezone** | Shows the zone captured at sign-up (e.g. Australia/Brisbane) | Code | ☐ | |
| 7.5 | **Your record → Download as JSON** and **Download as Markdown** | Each downloads one file containing the loop, its versions and outcomes | Code | ☐ | |
| 7.6 | **Claude connector** | Says the connector is optional; Server URL is this site's address + `/mcp` with a **Copy** button that changes to "Copied"; six setup steps; what Claude can do; note that drafted loops arrive paused | Walked | ☐ | |

## 8. Claude connector (production only)

Claude connects from Anthropic's cloud, so this only works against the public
HTTPS deployment on port 443, not `patyourself.test`.

| ID | Steps | Expected | Prov. | Pass | Notes |
|---|---|---|---|---|---|
| 8.1 | Follow the steps on Settings → Claude connector (Customize → Connectors → + Add → Add custom connector; OAuth client **Register automatically**) | Claude opens the PatYourSelf sign-in and consent screen; approving it connects | Code | ☐ | |
| 8.2 | In a Claude chat with the connector on, ask it to draft a loop with you | The loop appears in **Loops** as **Paused**; its page says "Claude drafted this loop." with **Activate loop** | Code | ☐ | |
| 8.3 | **Activate loop** | Status becomes Active; its action shows on Today when due | Code | ☐ | |
| 8.4 | Ask Claude to log an outcome | It appears on Today / the record exactly as if logged in the app | Code | ☐ | |

## 9. Responsive spot-check

Repeat 2.1, 3.3 and 5.2 at 375px wide.

| ID | Steps | Expected | Prov. | Pass | Notes |
|---|---|---|---|---|---|
| 9.1 | Phone width | Bottom tab bar instead of the side rail; the New loop form is usable without horizontal scrolling | Code | ☐ | |

---

## Run log

| Date | Tester | Build / commit | Sections run | Result |
|---|---|---|---|---|
| 2026-11-23/24 | Claude (blind walkthrough) | main + uncommitted first-run work | 1, 2, 3.1/3.3/3.4, 4.1–4.2, 7.1/7.3/7.6 | Found the no-way-to-create-a-loop dead end; fixed, then re-walked 3.3–3.4 |
