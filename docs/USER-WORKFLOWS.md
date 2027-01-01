# User workflows

Every feature PatYourSelf is supposed to have, written as things a person does, so each one can be
walked in a real browser. Compiled 2026-12-31 from the routes, controllers, validation rules, screens
and the design docs.

Not to be confused with `docs/WORKFLOWS.md`, which documents the *module architecture* (gym and
whatever comes next). `docs/UAT.md` is the earlier checklist from the first-run walkthrough; everything
it covers is included here.

**Expected results come from reading the code.** The Result column says what happened when each one was
walked in Chrome on 2026-12-31 against the local site. Every gap it found was fixed after that run. G34 and G35
were found later, by reading the code, and are fixed.

## How to read it

Each workflow has an ID, what it **needs**, the **steps**, and what to **expect**. The index carries a
status and a Result column. G numbers point to [Gaps and bugs](#gaps-and-bugs).

| Status | Meaning |
| --- | --- |
| **Ready** | Can be walked in Chrome against `https://patyourself.test` today |
| **Setup** | Can be walked in Chrome after the setup item named beside it (see [Setup](#setup)) |
| **Manual** | Needs a person, a phone, an OS dialog, or production |
| **No UI** | The backend supports it and nothing on screen reaches it |

---

## Index

### A. Account and access

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| A1 | Arrive on the landing page | Ready | Pass |
| A2 | Create an account | Ready | Pass |
| A3 | Verify the email address | Ready | Pass |
| A4 | Log in | Ready | Pass. G22 on the 6th quick try, fixed and rechecked the same day |
| A5 | Log out | Ready | Pass. G21 fixed and rechecked the same day |
| A6 | Reset a forgotten password | Ready | Pass. G23 fixed and rechecked the same day |
| A7 | Log in with two-factor | Ready, after I3 | Pass |
| A8 | Log in with a passkey | Manual, S2 | Not run, needs a person |
| A9 | Be turned away when not allowed | Ready | Pass, 11 pages |

### B. First run

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| B1 | See a next step on every empty screen | Ready | Pass |

### C. Loops

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| C1 | Create a loop | Ready | Pass |
| C2 | Create a loop, the other shapes | Ready | Pass |
| C3 | Browse, search and filter loops | Ready | Pass. G12 fixed and rechecked |
| C4 | Read the loop page | Ready | Pass |
| C5 | Activate a loop that is not running | Ready | Pass |
| C6 | Edit a loop (name, chain, type) | Ready | **Fail**, G1. Fixed and rechecked the same day |
| C7 | Pause or archive a loop | Ready | **Fail**, G1. Fixed and rechecked the same day. No delete, on purpose |

### D. Actions

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| D1 | Add an action | Ready | Pass. G14 fixed and rechecked |
| D2 | Edit an action | Ready | Pass. G14 fixed and rechecked |
| D3 | Retire an action | Ready | Pass |

### E. Logging

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| E1 | See what today holds | Ready | Pass |
| E2 | Log "Did it" | Ready | Pass |
| E3 | Log "Did not hold" | Ready | Pass |
| E4 | Log "Never happened" | Ready | Pass |
| E5 | Log a cue-anchored action | Ready | Partial, G16. Fixed and rechecked |
| E6 | Catch up on past days | Ready | Partial, G26, G14. Both fixed and rechecked |

### F. Experiments

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| F1 | Give a verdict at the review date | Setup, S5 | Partial, G5. Fixed and rechecked the same day |
| F2 | End an experiment early | Ready | Partial, G5, G28. Fixed and rechecked the same day |
| F3 | Start the next experiment, same cadence | Ready | **Fail**, G2. Fixed and rechecked the same day |
| F4 | Start the next experiment, new cadence | Ready | Pass. G14 fixed and rechecked |
| F5 | Compare past experiments | Ready | Pass. G18 fixed and rechecked |

### G. Record and progress

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| R1 | Read overall progress | Ready | Partial, G17, G8, G9. G17 fixed and rechecked the same day, G8 and G9 fixed and covered by tests |
| R2 | Read one loop's record | Ready | Partial, G8. Fixed and covered by a test |
| R3 | Keep a note | Ready | Pass. G14 fixed and rechecked |
| R4 | Export everything | Ready | Pass. G19, G33. Both fixed and rechecked. G34, G35, fixed since. Both formats fetched in the page, not saved as files |

### H. Reminders and inbox

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| H1 | Get a cue in the inbox | Setup, S3 | Pass. G15 fixed and rechecked |
| H2 | Read cues | Setup, S3 | **Fail**, G7. Fixed and rechecked the same day |
| H3 | Choose how reminders arrive | Ready | Pass |
| H4 | Receive reminder emails | Setup, S2 S3 S4 | **Fail**, G25. Fixed and rechecked the same day. Every-cue emails and Off pass |
| H5 | Log straight from an email | Setup, S2 S3 S4 | Partial, G3, G6, G30. All fixed and rechecked |

### I. Settings

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| I1 | Update name and email | Ready | Pass. G24 fixed and rechecked the same day |
| I2 | Change password | Ready | Pass |
| I3 | Turn two-factor on and off | Ready | Pass |
| I4 | Add and remove a passkey | Manual, S2 | Not run, needs a person |
| I5 | Change timezone | Ready | **Fail**, G20, G11. Fixed and rechecked the same day. G32 fixed and rechecked |
| I6 | Change appearance | Ready | Pass |
| I7 | Read the Claude connector page | Ready | Pass |
| I8 | Delete the account | Ready, throwaway account only | Pass |

### J. Companion (Blob)

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| J1 | Blob arrives and grows | Ready | Pass |
| J2 | Play with Blob | Ready | Pass |
| J3 | Name Blob | Ready | Pass |
| J4 | Discover and learn a skill | Ready | Pass |
| J5 | Gather materials | Ready, after J4 | Pass |
| J6 | Build tools and containers | Ready, after J5 | Pass |
| J7 | Build the shelter and go inside | Ready, after J6 | Pass. The 5-insight gate was already met, so it was not seen |
| J8 | Manage the bag: chest, woodpile, drop | Ready, after J6 and J7 | Pass |

### K. Gym

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| K1 | Turn a loop into a gym loop | Ready | Pass |
| K2 | Build a routine | Setup, S6 | Pass. G13, fixed and rechecked |
| K3 | Record a session | Setup, S6 | Partial, G4, G14. Both fixed and rechecked |
| K4 | Look back at one exercise | Setup, S6 | Partial, G10, G31. Both fixed and rechecked |

### L. Claude connector

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| L1 | Connect Claude | Manual, production | Not run |
| L2 | Draft a loop with Claude | Manual, production | Not run |
| L3 | Daily check-in with Claude | Manual, production | Not run |
| L4 | Review an experiment with Claude | Manual, production | Not run |
| L5 | Change the notebook from Claude | Manual, production | Not run |

### M. Across the app

| ID | Workflow | Status | Result |
| --- | --- | --- | --- |
| M1 | Move around the app | Ready | Pass. G27 fixed and rechecked |
| M2 | Use it at phone width | Ready | Partial, G29, G10. Both fixed and rechecked. No screen scrolls sideways at 360px or 320px |
| M3 | Install it as an app | Manual | Not run, needs a person |
| M4 | Keep one person's data from another | Ready | Pass, 8 of 8 refused |

The JSON API (`/api/*`, Sanctum tokens) has no screens, so it is left to `tests/Feature/Api`.

---

## Gaps and bugs

All were seen in the browser or on the command line on 2026-12-31, unless the row says otherwise. Worst
first within each group. Rows marked **Fixed** describe the old behaviour; the rest are open.

### Most serious

| ID | What | Where | Seen in |
| --- | --- | --- | --- |
| **G25** | **Fixed.** **One account can stop the daily digest for everyone after it.** If a person on the digest has nothing timed open today and at least one cue-anchored action, `reminders:digest` crashes with `Call to undefined method App\Services\Scheduling\TodaysOccasion::getKey()`. The whole run ends there, so later accounts get no digest, and it repeats every minute. A new account with default settings and one anchored action is enough. Cause: with no timed occasions, `->get()->map()` stays an Eloquent collection, which the queue then tries to serialise as models. The tests miss it because they use `Notification::fake()` | `TodaysOccasions.php:62-69`, `DigestDispatcher.php:55` | H4 |
| **G2** | **Fixed:** "Keep" now carries every running action with its schedule and routine, and the form says that a new cadence retires them. **Starting the next experiment retires every action on the loop and creates one.** A loop with 6 actions went to 1, and a gym loop with two routines went to one action with an empty routine. No warning. "Keep the current cadence" copies the action added last, not the main one. Retired actions cannot be brought back in the app | `StartExperiment.php:119-125` | F3 |
| **G20** | **Fixed**, but schedules it already moved stay where they are. **Changing timezone skips any schedule that has not started yet.** The page says every future occasion moves. Going Brisbane, New York, Brisbane left an 08:47 action at 23:47, with no message | `TimezoneController.php:75-80` | I5 |
| **G1** | **Fixed** under Loop settings, except delete, which is left out on purpose: archiving puts a loop away without losing its record. Bringing back an archived loop also re-arms its schedule now, where before it would have filled in every missed occasion. **A loop cannot be edited, paused, archived or deleted in the app.** The routes exist and accept all of it, and two specs assume the app does it (`2026-08-24-mcp-create-loop`, `2026-08-30-writable-notebook`). The loop page only sends "activate" and the workflow choice. An archived loop also has no way back, because Activate shows for paused loops only | `IntentionController.php:274,283`, `loops/show.tsx:168` | C6, C7 |
| **G7** | **Fixed.** **Opening an unread cue bounces back to the inbox.** The cue is marked read, the loop page flashes, then the inbox returns. 3 of 3. Cues already read open normally | `inbox.tsx:113` | H2 |
| **G17** | **Fixed** by wording: the line now says "In what you are running now". The figures were meant to cover running versions. **The Progress headline is wrong once a loop has a second version.** It says "Of every occasion you have decided" but counts running versions only. It showed 18 of 20 held and 0 skipped when the account had 30 of 37 and 1 skipped | `ProgressController.php:101-108`, `progress/index.tsx` | R1 |

### Missing feedback or dead ends

| ID | What | Where | Seen in |
| --- | --- | --- | --- |
| **G4** | **Fixed:** the outcome replaces the form, and a refused second press says so. Logging from the gym session screen shows no confirmation. The form stays as it was, and a second press is refused with nothing shown. The outcome is stored once | `training/session.tsx:92`, `verdict-form.tsx:85`, `OccurrenceLogController.php:25` | K3 |
| **G5** | **Fixed:** the experiment card shows both, and a message confirms the save. A verdict and its note leave no trace on the page once given, until a newer version replaces that one | `experiment-header.tsx:109` | F1, F2 |
| **G28** | **Fixed:** a message says it was not saved. A second verdict from another tab is refused, but its message sits on a form that disappears at the same moment. The person believes it was saved | `conclude-experiment-form.tsx:70` | F2 |
| **G3** | **Fixed:** it opens that occasion, with the form to log it, also after a login. The email's "the strategy didn't hold" link opens the loop page, which has no way to log | `ActionDueNotification.php:81` | H5 |
| **G6** | **Fixed** by wording: the page says an outcome stays as it was logged, and links to where a note can be written. The page after an email log says "You can change this in the app." Outcomes cannot be changed | `quick-log.blade.php:56` | H5 |
| **G16** | **Fixed:** an action waiting for its cue is left out of "N left" until it is started, and the finished message says that it waits. A cue-anchored action opens again after each log. That is deliberate and tested, but "N left" then never reaches 0 and the finished message never shows for that person | `TodaysOccasions.php:78-92`, `dashboard.tsx:259` | E5 |
| **G26** | **Fixed:** the list says that only the newest are shown. The limit of 100 stays. "Show everything further back" stops at 100 rows without saying so. The test account had 819 | `CatchUpController.php:28,53` | E6 |
| **G10** | **Fixed** with the tab bar. There is still no back button, on purpose: two screens lead here. The exercise history screen has no back button, and no tab bar at phone width, so it is a dead end there | `training/progression.tsx:46` | K4, M2 |
| **G11** | **Fixed.** Saving the timezone shows no confirmation. Profile, password and reminders all do | `TimezoneController.php:54,76` | I5 |
| **G24** | **Fixed:** the link goes out with the change, and the message says so. Changing the email address locks the person out of the app until they verify, but no email is sent. They have to press resend | Profile update | I1 |
| **G22** | **Fixed:** any form sent too often stays open and says how many seconds to wait. The 6th quick login shows a bare "429 Too Many Requests" with no guidance | `FortifyServiceProvider.php` | A4 |
| **G12** | **Fixed:** the filter is gone. "Completed" is a filter on Loops, but neither the app nor Claude can set it | `loops/index.tsx:25` | C3 |
| **G13** | **Fixed:** a search in the routine picker ends with a way to add your own. People cannot add their own exercises. The catalogue supports it and nothing writes one | `Exercise.php:66` | K2 |
| **G34** | **Fixed**, covered by tests only: the export carries each action's routine, and each occasion's sets whether or not it was logged. The export leaves out gym routines and recorded sets, so it is not the whole record it says it is. Found while designing G13 | `RecordExport.php` | R4 |
| **G35** | **Fixed**, covered by tests only: each action names its experiment, oldest first. The export does not say which experiment an action belonged to. A new experiment copies the running actions, often under the same title, so nobody can tell whose results are whose. Found while fixing G34 | `RecordExport.php` | R4 |

### Wording and display

| ID | What | Where | Seen in |
| --- | --- | --- | --- |
| **G14** | **Fixed:** each form says what is missing in the words on the screen, such as "Pick a time." Raw validation text reaches people: "The time field is required when kind is clock.", "The anchor field is required when kind is anchored.", "The action title field is required when cadence is change.", "The title field must be a string.", and "The reason / body / reps field is required." | Form requests | D1, D2, E6, F4, K3, R3 |
| **G15** | **Fixed:** the action comes first with the loop under it, and a cue from an earlier day carries that day. Inbox cues name the loop but not the action, so several rows read the same: "Morning pages — due now" | Inbox | H1 |
| **G8** | **Fixed**, covered by tests only: the record, the Loops card and the progress card say how many were skipped, and the count above the progress cards includes them. With only skipped occasions, Progress and the record say "the record starts on the first occasion you log", and the Loops card says "nothing logged yet" | `record.tsx`, `loops/index.tsx`, `progress-card.tsx`, `ProgressController.php` | R1, R2 |
| **G9** | **Fixed**, covered by a test only: the test account now has 3 of 8 versions ahead, so the line does not show. With 4 versions running and all ahead, Progress says "Both running versions" | `progress/index.tsx:146` | R1 |
| **G18** | **Fixed** on Progress and the record: they say there is no earlier result to compare against. A second version whose first had no outcomes is described as "First version · nothing to compare against yet" | `progress-card.tsx`, `record.tsx` | F5, R1 |
| **G19** | **Fixed:** both use the person's own timezone. The export's file name and "Exported" stamp use UTC, so they carried yesterday's date | `ExportController.php` | R4 |
| **G32** | **Fixed.** Browsers still report old timezone names: Chrome says `Asia/Calcutta` for India. **"Use this" on the timezone screen then selected the first zone in the list**, Africa/Abidjan, ready to be saved. Sign-up dropped the name where the server does not know the old ones, leaving the account with no timezone. Found because CI is such a server | `settings/timezone.tsx`, `CreateNewUser.php` | A2, I5 |
| **G33** | **Fixed:** every time is in the person's own timezone, with the offset that day had. Inside the export every other time is in UTC, so in the Markdown file a 07:30 occasion in Brisbane reads as 21:30 the day before. Found while fixing G19 | `RecordExport.php` | R4 |
| **G29** | **Fixed:** the count and the button drop to a second line when they do not fit. On narrow phones the Loops header is too wide. At 360px "New loop" is cut off and the page scrolls sideways. At 390px it fits | `loops/index.tsx` | M2 |
| **G31** | **Fixed:** both write "31 Dec". The exercise history logs a hydration error, because the server writes "Dec 31" and the browser "31 Dec". Found while rechecking G10, with the Vite dev server running | `occasion-date.ts` | K4 |
| **G27** | **Fixed:** the room is drawn only in the browser. It showed in local development only, as production does not render pages on the server. The Companion page logs a hydration error in the console, because server and browser each stamp their own time | `companion.tsx` | M1 |

### Privacy and security

| ID | What | Where | Seen in |
| --- | --- | --- | --- |
| **G21** | **Fixed** by encrypting the history. Pressing Back several times shows the login form, sometimes with the old path left in the address bar. After logging out, the browser's Back button shows the last private page until it is reloaded | Inertia history is not encrypted | A5 |
| **G23** | **Fixed** for password reset. Sign-up still tells, because it has to refuse an address that is taken. Forgot password says "We can't find a user with that email address.", which reveals who has an account | Fortify default text | A6 |
| **G30** | **Fixed:** the link opens a page that names the occasion, and its button records the outcome. Email links record the outcome as soon as they are opened. Mail scanners that open links could record one by themselves. **A risk from the design; not seen happening** | `QuickLogController.php` | H5 |

**Small things, all fixed and rechecked in Chrome on 2027-01-01:** Blob "put together a axe" and "a planks". The arrow on a gym action sat on
its own line above the name. After a log, the latest passed row said "Tap to record" instead of "Still open".
A finished one-off kept a row with no schedule line; it now says "was on 31 Dec at 07:30". The Companion page
heading stayed "Blob" after a rename. Intervention stages were lowercase in the next-experiment form.

---

## Setup

| ID | Setup | Why | State on 2026-12-31 |
| --- | --- | --- | --- |
| S1 | Back up `database/database.sqlite` before the run | The run writes real rows | Done: `database/database.sqlite.uat-backup-20261231` |
| S2 | Set `APP_URL=https://patyourself.test` in `.env` | It is `http://localhost`. Passkeys are tied to that host, and links in scheduled emails are signed for it, so both fail on `patyourself.test` | Done |
| S3 | Run `php artisan actions:fire` by hand when a cue is due | No scheduler is running locally, and no cue has ever been delivered | Per test |
| S4 | Run `php artisan queue:work --stop-when-empty` after triggering mail, and `php artisan reminders:digest` for the digest | Reminder emails are queued and no worker is running | Per test |
| S5 | Start an experiment with "Review it after" 1 day, then move that version's `review_at` into the past in the local database | No version is currently waiting for a verdict | Per test |
| S6 | `php artisan db:seed --class=ExerciseCatalogueSeeder` | The exercise catalogue is empty, so every search finds nothing. Always name the class: the bare command also creates a test user | Done: 876 exercises |

**Assets.** Vite is running and serves current code. If it stops, run `npm run build` first: the saved
build can be older than the code.

**Mail.** Mail is written to `storage/logs/laravel.log`. Latest verification link:

```bash
grep -o 'https\?://[^ "<>]*email/verify/[^ "<>]*' storage/logs/laravel.log | tail -1 | sed 's/&amp;/\&/g'
```

**Accounts** (local database only)

| Account | Use it for |
| --- | --- |
| A new `uat-YYYYMMDD@example.com` | A, B, C, D, E, H, I, and J from the start |
| `test@example.com` | Anything needing history: 4 loops, two versions each, about 35 outcomes, 5 reflections, many unanswered days, and a lean-to. Created by the seeder, so the password is `password`. Since the run it also has a cabin and 4 more loops named "UAT …" |
| `uat-20261231@example.com` | Made in the 2026-12-31 run: 3 loops, one of them gym. Same password as the standing account in `docs/UAT.md` |
| `uat-20261231-skips@example.com` | Deleted on 2026-12-31 to run I8. Make a new throwaway account to repeat it |
| `ux-tester-1123@example.com` | Second person for M4. Password in `docs/UAT.md` |
| The owner's own account | **Do not touch** |

**Chrome notes**

- A new timed action starts at its *next* occurrence. To have something due today, choose a time a few
  minutes ahead.
- Blob's frames stop while the tab is hidden, so judge animation by the `data-animation` attribute.
- Exports download files, and passkeys open a system dialog. Both need a person's go-ahead.
- Local password rules are looser than production's (12+ characters, mixed case, number, symbol).

---

## A. Account and access

### A1. Arrive on the landing page
- **Needs:** logged out.
- **Steps:** open `/`. Try "how it works", **Log in**, **Create account**, **Get started**, **I already have an account** and **Start your first loop**.
- **Expect:** headline "Evidence, not willpower." and the four stages Cue, Craving, Response, Reward. "How it works" scrolls down. The other links go to login or register.

### A2. Create an account
- **Needs:** logged out, an unused email.
- **Steps:** on `/register` fill Name, Email address, Password and Confirm password, then **Create account**.
- **Expect:** the "Email verification" page. The browser's timezone is saved silently (check in I5).
- **Also try:** mismatched passwords, a short password, an email already in use. Each shows an error on its field and creates nothing.

### A3. Verify the email address
- **Needs:** A2 just done.
- **Steps:** press **Resend verification email**, then open the link from the log.
- **Expect:** a "new verification link has been sent" message, then landing on **Today**.
- **Also try:** opening `/dashboard` before verifying, which returns to the verification page. **Log out** works from that page.

### A4. Log in
- **Needs:** a verified account, logged out.
- **Steps:** on `/login` enter email and password, then **Log in**.
- **Expect:** lands on Today.
- **Also try:** a wrong password (error, stays on the page); six quick wrong tries (told to wait); opening `/loops` logged out, then logging in (lands on Loops).

### A5. Log out
- **Steps:** **Settings → Log out**, under the settings list.
- **Expect:** logged out. Opening `/dashboard`, or pressing Back, asks for login.

### A6. Reset a forgotten password
- **Needs:** logged out.
- **Steps:** login page → **Forgot your password?** → enter the email → **Email password reset link** → open the link from the log → new password twice → **Reset password**.
- **Expect:** "If that address has an account, a password reset link is on its way.", the same for any address. Then the email address shown read-only on the reset page, then login with a success message. The new password works and the old one does not.
- **Also try:** an unknown email, and using the same link twice.

### A7. Log in with two-factor
- **Needs:** I3 done, with a recovery code kept.
- **Steps:** log in with the password, then enter the 6-digit code.
- **Expect:** lands on Today.
- **Also try:** a wrong code; **login using a recovery code** with a saved code, which works once only.

### A8. Log in with a passkey
- **Needs:** I4 done, S2.
- **Steps:** login page → **Sign in with a passkey** → approve in the system dialog.
- **Expect:** lands on Today without a password.

### A9. Be turned away when not allowed
- **Needs:** logged out.
- **Steps:** open `/dashboard`, `/loops`, `/progress`, `/companion`, `/inbox`, `/catch-up`, `/export` and `/settings/profile`.
- **Expect:** each one goes to login.

---

## B. First run

### B1. See a next step on every empty screen
- **Needs:** a verified account with no loops.
- **Steps:** open each main screen.
- **Expect:**
  - **Today:** "Start with one loop" and **Create your first loop**.
  - **Loops:** "No loops yet", **Create your first loop**, and a link to the Claude connector page.
  - **Progress:** "No active loops yet", **Create a loop**, **View your loops**.
  - **Companion:** "Blob turns up once there is something in the record."
  - **Inbox:** "No cues yet".
  - **Catch up** (`/catch-up`): "Nothing waiting to be logged."

---

## C. Loops

### C1. Create a loop
- **Steps:** **Loops → New loop**. Fill:
  - name "Morning pages", **Build**
  - cue "Coffee finishes brewing", craving "A clear head", response "Write one page", reward "Feeling caught up"
  - intervene at **Cue**, try "Leave the notebook open on the coffee machine"
  - action "Write one page", **At a time**, a few minutes from now, **Daily**
  - **Create loop**
- **Expect:** the new loop's page with badges **Build** and **active**, "v1 · cue · Day 0 · open-ended", the approach, and the action with its cadence. It also appears on Today and under "Running now" on Loops.
- **Also try:** submitting empty (the browser stops on the first required field); the back arrow (nothing is created).

### C2. Create a loop, the other shapes
- **Steps and expect:**
  - **Break** shows a Break badge.
  - **After something else** with "After I pour my coffee" replaces the time fields. The cadence reads "after I pour my coffee", with no doubled "after".
  - Unticking **Schedule it now** hides the action fields, and the loop is created with no action.
  - Intervening at Craving, Response or Reward highlights that stage.
  - **Once, Weekdays, Weekly, Fortnightly, Monthly** each give a cadence line that reads correctly.

### C3. Browse, search and filter loops
- **Needs:** several loops, one paused (`test@example.com` has this).
- **Steps:** open **Loops**, search for a word that appears only in a cue, then use All, active, paused and archived.
- **Expect:** running loops first, then "Not running". Each card shows the chain, approach, version, day and record count. Search covers the name and all four stages. Search and filter combine. No match shows "No loops match that." with **Clear the filters**.
- **Watch:** G12.

### C4. Read the loop page
- **Steps:** open a loop. Expand **Habit anatomy** and **Loop settings**.
- **Expect:** badges, experiment card, Actions, the chain, Past experiments (only from v2), the link to the record, and settings. The stage being worked on says "strategy acts here".

### C5. Activate a loop that is not running
- **Needs:** a paused or archived loop. `test@example.com` has a paused "Read before bed".
- **Steps:** open it, then **Activate loop**.
- **Expect:** the badge becomes active and the button goes. Actions start from their next occurrence, with no backlog for the days it was stopped. A loop drafted by Claude says so.

### C6. Edit a loop (name, chain, type)
- **Steps:** **Loop settings → Edit this loop** → change the name, description, build/break or any stage → **Save**.
- **Expect:** the form opens on what the loop already says. "Loop updated." appears, the form closes and the page shows the new words. A changed stage is recorded as a correction and earns Blob XP; changing only the name is not.
- **Also try:** an empty stage (the browser stops on it); **Cancel** (nothing changes).

### C7. Pause or archive a loop
- **Steps:** **Loop settings → Pause loop**, then **Activate loop**, then **Archive loop**, then **Activate loop** again.
- **Expect:** each says what it did and the badge follows. A stopped loop leaves Today, Catch up and Progress, sends no reminders, and sits under "Not running" on Loops. Its record is untouched. A paused loop can still be archived; an archived one can only be activated.
- **Not offered:** deleting a loop. It would remove its experiments, actions and outcomes.

---

## D. Actions

All on the loop page, under **Actions**.

### D1. Add an action
- **Steps:** **Add an action** → what to do, when, time, how often → **Add**.
- **Expect:** it joins the list and the form clears. It shows on Today when due.
- **Also try:** no title, no time, and "After something else" with nothing filled. Each shows an error. "How often" starts on **Once** here, but on Daily when creating a loop.

### D2. Edit an action
- **Steps:** **Edit** → change something → **Save**.
- **Expect:**
  - Changing only the name keeps its schedule and past outcomes.
  - Changing the time or cadence updates the cadence line and Today.
  - Once, Weekly, Fortnightly and Monthly ask for **Starts on**. Daily and Weekdays do not.
  - A one-off set in the past is refused: "Pick a date that has not passed." or "Pick a time that has not passed."
  - A past start date on a repeating action moves forward to the next matching day.
  - Monthly on the 31st uses the last day of a short month and returns to the 31st after.
  - **Cancel** changes nothing.

### D3. Retire an action
- **Steps:** **Retire**.
- **Expect:** it leaves the list and Today at once, with no confirmation and no undo. Its past outcomes stay in the record.

---

## E. Logging

### E1. See what today holds
- **Needs:** a mix of past, upcoming and cue-anchored actions today.
- **Expect:** the date, "N recorded · N left", occasions in time order with a line at the current time, anchored ones last and not counted as left. The most recent passed one is already open as "Due now"; earlier ones say "Still open · tap to record". Unanswered days before today never appear.
- **Also try:** an account with loops but nothing due, which shows "Nothing due today."

### E2. Log "Did it"
- **Steps:** open an occasion → **Did it** → **Log it**.
- **Expect:** the button is off until something is chosen. The row stays, marked "Logged · did it", the count moves, and Blob in the corner reacts. When all are answered: "Everything today has an answer. Nothing else is owed." With an anchored action still on offer: "Nothing else is owed today. What is anchored waits for its cue."
- **Note:** `UAT.md` 5.2 mentions an optional note here. The note box only appears for "Did not hold".

### E3. Log "Did not hold"
- **Steps:** **Did not hold** → choose a reason → optionally add a note → **Log it**.
- **Expect:** "What got in the way?" with six reasons. The button waits for a reason. The record shows "reason — note" in the person's exact words.

### E4. Log "Never happened"
- **Steps:** **Never happened** → **Log it**.
- **Expect:** no reason asked. It counts as skipped and never lowers the rate.

### E5. Log a cue-anchored action
- **Needs:** an "After something else" action.
- **Steps:** open it at the end of today's list and log any outcome.
- **Expect:** it shows as recorded once, not twice, and is dated today in the record.

### E6. Catch up on past days
- **Needs:** unanswered past occasions (`test@example.com`).
- **Steps:** **Loops → Catch up**. Log one of each outcome. Then **Show everything further back**.
- **Expect:** the last 14 days, grouped by loop, with no count and nothing called overdue. "Did not hold" asks for the person's own words. A logged row leaves the list, and the record dates it to the day it happened with "logged {date}" beneath.
- **Also try:** "Did not hold" with nothing written, which shows an error.

---

## F. Experiments

### F1. Give a verdict at the review date
- **Needs:** S5.
- **Steps:** Today → "Ready for a verdict" → **Give it a verdict** → choose → **Record the verdict**.
- **Expect:** Today and the Loops card both ask for it. "It did not hold" needs a note. Afterwards the prompt is gone from both, and the version keeps running until the next one starts. Its card shows the verdict and the note.

### F2. End an experiment early
- **Steps:** loop page → **Loop settings → End this experiment early** → choose → **Record the verdict**.
- **Expect:** "Verdict recorded." The section disappears, the card shows the verdict, and the loop keeps running.
- **Also try:** two tabs both giving a verdict. The second is refused with a message, and the card keeps the first.

### F3. Start the next experiment, same cadence
- **Steps:** **Loop settings → Start the next experiment** → pick a stage, write the approach, why, why the old one is being replaced, and days to review → **Keep the current cadence** → **Start this experiment**.
- **Expect:** the card becomes v2, "Day 0 of N". v1 moves to Past experiments with its reason. The action keeps its schedule and takes its name from the new approach.
- **Also try:** no approach (error); no review days ("open-ended"); a loop with several actions, and a gym loop with a routine.
- **Watch:** G2.

### F4. Start the next experiment, new cadence
- **Steps:** as F3, but **Set a new cadence** and fill the action.
- **Expect:** the new action has the new name and schedule. Missing name or time shows an error.

### F5. Compare past experiments
- **Needs:** a loop with two or more versions and outcomes on each (`test@example.com`).
- **Expect:** Past experiments, oldest first, each with its stage, approach, "N of N held", verdict and reasons. Outcomes stay with the version that was running. The card compares the current rate with the previous one.

---

## G. Record and progress

IDs here start with R, so they do not clash with the gaps above.

### R1. Read overall progress
- **Steps:** open **Progress**.
- **Expect:** a sentence with held out of decided for the versions running now, then decided, skipped and versions running. One card per active loop, which opens that loop's record. Paused and archived loops are not shown. Loops with nothing decided sit under "Nothing to show yet".
- **Watch:** G8 (log only skips), G9 (needs three loops ahead).

### R2. Read one loop's record
- **Steps:** Loops card → **The record**. Try each "Where it goes" tab, each filter, **the full record**, **Back** and **The loop itself**.
- **Expect:** held out of decided, skips stated separately, last recorded date in the person's own timezone. Every cut adds up to the same total. "What you said when it didn't hold" is word for word. "The reading" shows the latest reflection, or "No reflection written yet." The list starts at 30 and can show all.
- **Watch:** G8.

### R3. Keep a note
- **Steps:** bottom of the record → "Something you noticed" → **Keep this note**.
- **Expect:** it joins the list by date, exactly as typed, and the box clears. No edit or delete, by design. An empty note is refused.

### R4. Export everything
- **Steps:** **Settings → Your record → Download as JSON**, then **Download as Markdown**.
- **Expect:** two files named `patyourself-{date}`. Both hold every loop, version, outcome, reason and note, and each action names the version it belonged to. For a gym loop, both also hold each action's routine and every set recorded, even on an occasion nobody logged.

---

## H. Reminders and inbox

### H1. Get a cue in the inbox
- **Needs:** an action due a minute ago, S3.
- **Expect:** a badge on Inbox, and "{action} — due now" with the loop under it and a dot. A cue from an earlier day shows that day in place of "due now". Running the command again adds nothing.
- **Also try:** logging the occasion, which clears its cue.

### H2. Read cues
- **Steps:** open an unread cue. Return to Inbox. Then **Mark all read**.
- **Expect:** the cue opens its loop, loses its dot and lowers the badge. Mark all read clears the rest and the button goes.
- **Watch:** G7.

### H3. Choose how reminders arrive
- **Steps:** **Settings → Notifications** → Off, Daily digest (with a time) or Every cue → **Save**.
- **Expect:** "Reminder settings updated." and the choice survives a reload. The time only shows for the digest.

### H4. Receive reminder emails
- **Needs:** S2, S3, S4.
- **Steps:** set **Every cue** and let one fire. Then set **Daily digest** with a time already past and run the digest.
- **Expect:** a cue email with Done, Didn't happen, a didn't-hold link and Manage your reminders. The digest lists today's open occasions, once a day at most, and is not sent if there are none. **Off** sends neither, but the inbox still fills.

### H5. Log straight from an email
- **Needs:** H4.
- **Steps:** in a logged-out window open **Done** and press **Record as done**. Open the link again. Open **Didn't happen** for another occasion. Change one character of a link. Follow the didn't-hold link.
- **Expect:** opening the link shows "Not recorded yet" with the action and its time, and records nothing. The button gives "Recorded", with no login needed. Opening the link again says "No change made". The altered link says "This link has expired". The didn't-hold link should lead somewhere it can be logged.
- **Watch:** G3, G6, G30.

---

## I. Settings

### I1. Update name and email
- **Steps:** **Settings → Profile** → change the name → **Save**. Then change the email.
- **Expect:** "Profile updated." A new email becomes unverified and is sent a verification link, which can be sent again, and the main screens ask for verification until it is done.
- **Also try:** an email already in use.

### I2. Change password
- **Steps:** **Settings → Security** → confirm the password → Update password → **Save**.
- **Expect:** "Password updated." The new password works at the next login.
- **Also try:** a wrong current password, and a mismatched confirmation.

### I3. Turn two-factor on and off
- **Steps:** Security → **Enable 2FA** → scan or copy the key → **Continue** → enter the code → **Confirm**. View the recovery codes and **Regenerate codes**. Then **Disable 2FA**.
- **Expect:** it is only on after a correct code. Regenerating replaces the old codes. After disabling, login no longer asks for one.
- **Also try:** a wrong code, and closing the window halfway.

### I4. Add and remove a passkey
- **Needs:** S2, a person at the keyboard.
- **Steps:** Security → **Add passkey** → name it → **Register passkey** → approve. Later, remove it and confirm.
- **Expect:** it is listed with its name and dates, and works in A8. Removing it stops it working.

### I5. Change timezone
- **Steps:** **Settings → Timezone** → pick another → **Save**. Check Today and a cadence line. Change it back.
- **Expect:** the zone from sign-up is preselected. If the browser differs, **Use this** offers its zone, under the modern name when the browser reports an old one. A 07:30 action stays at 07:30 in the new zone, and past outcomes do not move. "Timezone updated." confirms the save.

### I6. Change appearance
- **Steps:** **Settings → Appearance** → Light, Dark, System.
- **Expect:** changes at once and survives a reload. Check Today, Loops, a record and the companion in dark.

### I7. Read the Claude connector page
- **Steps:** **Settings → Claude connector** → **Copy**.
- **Expect:** it says the connector is optional, shows this site's address ending `/mcp`, and lists the steps. The button says "Copied", or the page explains that the browser blocked it and selects the address.

### I8. Delete the account
- **Needs:** a throwaway account with a loop and outcomes. **It cannot be undone.**
- **Steps:** Profile → **Delete account** → enter the password → **Delete account**.
- **Expect:** back at the landing page, and login no longer works. A wrong password is refused and **Cancel** changes nothing.

---

## J. Companion (Blob)

### J1. Blob arrives and grows
- **Needs:** a new account.
- **Steps:** log outcomes one at a time and look at **Companion** after each.
- **Expect:**
  - Outcome 1: Blob. Outcome 3: legs. Outcome 4: arms. Outcome 5: shoes.
  - "Did not hold" counts the same as "Did it".
  - Later abilities and clothes come from *insights*: a verdict, a new experiment, a chain correction or a reflection. The first brings walking, the second a scarf.
  - "What has happened" lists each with its date, and never shows what is still to come.

### J2. Play with Blob
- **Steps:** press **Pet**, **Play** and **Poke**, and tap the scene. Dismiss a remark if there is one.
- **Expect:** Blob moves each time, with no limit and no score. **Wave** and **Jump** appear only once earned. The light follows the time of day, and Blob sleeps from 21:00 to 05:00.

### J3. Name Blob
- **Steps:** **Bag** → Name → **Save**. Then clear it and save again.
- **Expect:** the bag stays open and later messages use the name. Clearing it returns to "Blob". The limit is 24 characters.

### J4. Discover and learn a skill
- **Needs:** Blob present and 20 XP.
- **Steps:** tap the reeds, the fallen branches and the trunk. In the bag, buy a skill.
- **Expect:** the first tap on each opens the bag and lists its skill at 20 xp. The button is off if there is not enough. Buying takes 20 XP and says "{name} has learned to gather fibre."
- **XP:** outcomes earn 3, 2, then 1 each per day. A verdict earns 15, a new experiment 10, a chain correction 8, a reflection 5.

### J5. Gather materials
- **Needs:** a skill, then at least one outcome logged *after* learning it.
- **Steps:** tap the reeds. Or in the bag choose an amount and **take**.
- **Expect:** each outcome adds one unit to every learned spot. Fibre arrives in the bag. An empty spot and a full bag each say so, and nothing is lost.

### J6. Build tools and containers
- **Expect:** each uses up its materials and says "{name} put together a …". The button is off when something is missing.

| Item | Costs | Does |
| --- | --- | --- |
| rope | 3 fibre | material |
| basket | 4 fibre | +5 bag room |
| barrow | 4 deadfall | +5 bag room |
| axe | 2 deadfall, 1 rope | needed to use the trunk |
| handsaw | 2 timber, 1 rope | needed to make planks |
| planks ×3 | 1 timber | material |
| crate | 4 planks | +5 bag room |
| chest | 3 planks | storage at home |

### J7. Build the shelter and go inside
- **Needs:** planks. `test@example.com` already has a lean-to.
- **Steps:** bag → "Put up". Then **Go inside** and **Go outside**.
- **Expect:** lean-to for 4 planks, hut for 8, cabin for 14. The cabin also needs 5 insights and is not listed before then. Each replaces the last. Going inside shows the room.

### J8. Manage the bag: chest, woodpile, drop
- **Needs:** a chest for storing, a shelter for the woodpile.
- **Steps:** **put away**, **take out**, **stack it**, **drop**.
- **Expect:** the chest has no limit, and taking out respects bag room. Stacking wood cannot be undone. Drop destroys the stack with no confirmation, by design. Tools and containers cannot be dropped.

---

## K. Gym

### K1. Turn a loop into a gym loop
- **Steps:** loop page → **Loop settings → Recording** → **Gym** → **Save**.
- **Expect:** each action folds and gains a routine. Choosing **Nothing extra** hides it, and choosing Gym again brings it back intact.

### K2. Build a routine
- **Needs:** K1, S6.
- **Steps:** open an action → **Add an exercise** → search "bench" → pick one → sets and reps → **Add to the routine**. Add two more. Change a target, move one with ↑ and ↓, and **Remove** one.
- **Expect:** up to 20 matches. Order and targets survive a reload. No match says "Nothing in the catalogue matches that."
- **Add your own:** search "nordic curl" → **+ Add "nordic curl" as your own** → name, equipment if any, sets and reps → **Add to the routine**. It joins the routine, and later searches show it as "yours". Nobody else finds it.
- **Also try:** adding one that is already there, in other capitals. It is refused, and **Use …** takes the existing one with the sets and reps kept.

### K3. Record a session
- **Needs:** K2, with the action due today.
- **Steps:** Today → **Start workout** → check the weight and reps → **Save set 1**, and so on. After the last set press **Next: …**, and after the last exercise **Finish workout**, then log an outcome.
- **Expect:**
  - Every set shows at once, with the current one marked. Each starts from the same set last time, or from the set before it.
  - Empty weight means body weight, and shows a dash rather than 0.
  - Dots fill in per exercise. Pressing a saved set corrects or removes it.
  - Recording sets never logs the outcome. That is a separate press, and "Logged: Did it" then takes the form's place.
  - The next session shows "Last time 60kg · 10 / 10 / 8 · date".
- **Also try:** no reps (error); a cue-anchored gym action; **Start workout** from Catch up; leaving halfway (**Continue workout** goes back to the next exercise); no connection (it says the set was not saved and keeps the numbers); two tabs both logging (the second is told it was not saved).

### K4. Look back at one exercise
- **Needs:** K3.
- **Steps:** exercise screen → **Earlier sessions**, or press the exercise name in the routine.
- **Expect:** sessions newest first, showing exactly what was recorded, with no score, record or trend. With none: "Nothing recorded on this one yet."
- **Your own exercise:** **Edit this exercise** sits under the sessions. A new name shows on past sessions too. **Delete this exercise** shows only while no routine uses it and no session has sets on it. To reach one that is on no routine, search for it in the picker, pick it and press **Edit**.
- **Watch:** G10.

---

## L. Claude connector

Claude connects from the internet, so this needs the public site, and it writes to a real account.
The 21 tools are covered one by one in `tests/Feature/Mcp`.

### L1. Connect Claude
- **Steps:** follow the steps on **Settings → Claude connector**.
- **Expect:** PatYourSelf asks for login, then shows an **Authorize** page. Afterwards Claude lists 21 tools. Fewer means the connector is out of date and should be removed and added again.

### L2. Draft a loop with Claude
- **Steps:** ask Claude to draft a loop with you. Then do C5 in the app.
- **Expect:** the loop arrives **paused**, says "Claude drafted this loop.", and runs once activated.

### L3. Daily check-in with Claude
- **Steps:** use the **daily-check-in** prompt.
- **Expect:** Claude goes through unanswered occasions and asks for your reason before logging one that did not hold. The app shows the same outcomes and words.

### L4. Review an experiment with Claude
- **Needs:** a version past its review date.
- **Steps:** use the **review-experiment** prompt.
- **Expect:** a verdict, then a reflection that appears under "The reading" on the record.

### L5. Change the notebook from Claude
- **Steps:** ask Claude to correct a craving, pause and resume a loop, add, change and retire an action, start an experiment, add a note, build a gym routine, and give Blob a remark.
- **Expect:** each change shows in the app. This is currently the only way to do C6, and the pause and archive in C7.

---

## M. Across the app

### M1. Move around the app
- **Steps:** use Today, Loops, Companion, Progress, Inbox and Settings from a wide window.
- **Expect:** the right item is highlighted, including on inner pages. Browser Back works. The console shows no errors.

### M2. Use it at phone width
- **Steps:** at 390px wide, repeat C1, E2, R2, J4 and K3.
- **Expect:** tabs at the bottom instead of the side, no sideways scrolling, nothing cut off.
- **Watch:** G10.

### M3. Install it as an app
- **Needs:** a production build and a phone or desktop browser.
- **Expect:** it installs with its icon and opens in its own window.

### M4. Keep one person's data from another
- **Needs:** two accounts. Note a loop and a session address from the first.
- **Steps:** as the second person, open the first person's `/loops/{id}`, `/loops/{id}/record`, `/progress/{id}` and `/occurrences/{id}/session`.
- **Expect:** each is refused, and nothing of the first person's shows in the second's lists or export.

---

## Suggested order

Each pass sets up the next.

1. **New account:** A1–A5, A9, B1.
2. **Build and log:** C1, C2, C4, D1, D2, E1–E5, D3, J1–J3.
3. **History**, as `test@example.com`: C3, C5–C7, E6, F2–F5, R1–R4, J4–J8.
4. **Prepared:** F1, H1–H5, K1–K4.
5. **Settings:** I1–I3, A6, A7, I5–I7, M1, M2, M4.
6. **With a person:** I4, A8, M3, L1–L5.
7. **Last:** I8, on a throwaway account.

## Run log

| Date | Tester | Commit | Covered | Result |
| --- | --- | --- | --- | --- |
| 2026-12-31 | Claude, in Chrome | `f2bf668` plus 14 uncommitted files | 60 of 69 walked. I8 only as far as Cancel. Not run: A8, I4, M3, L1–L5 | 44 pass, 10 partial, 6 fail. 30 gaps, G1–G30 |
