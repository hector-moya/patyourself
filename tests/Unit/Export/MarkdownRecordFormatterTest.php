<?php

namespace Tests\Unit\Export;

use App\Services\Export\MarkdownRecordFormatter;
use Tests\TestCase;

class MarkdownRecordFormatterTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function record(): array
    {
        return [
            'exported_at' => '2026-08-30T09:00:00+00:00',
            'user' => ['name' => 'Hector', 'email' => 'h@example.com', 'timezone' => 'Europe/London'],
            'loops' => [[
                'title' => 'morning press-ups',
                'description' => null,
                'type' => 'build',
                'status' => 'active',
                'workflow' => null,
                'chain' => [
                    'cue' => 'the kettle clicks off',
                    'craving' => 'something to do with my hands',
                    'response' => 'ten press-ups',
                    'reward' => 'the coffee tastes earned',
                ],
                'created_at' => '2026-08-01T07:00:00+00:00',
                'strategies' => [
                    [
                        'version' => 1, 'status' => 'superseded',
                        'intervention_point' => 'cue', 'approach' => 'put the mat by the kettle',
                        'rationale' => 'the cue was invisible', 'change_reason' => 'abandoned',
                        'superseded_reason' => 'the kettle is not reliable at weekends',
                        'review_at' => null, 'verdict' => 'abandoned',
                        'verdict_note' => 'the kettle is not a reliable cue on weekends',
                        'created_at' => '2026-08-01T07:00:00+00:00',
                    ],
                    [
                        'version' => 2, 'status' => 'active',
                        'intervention_point' => 'response', 'approach' => 'two press-ups, not ten',
                        'rationale' => 'ten was the barrier', 'change_reason' => null,
                        'superseded_reason' => null, 'review_at' => null,
                        'verdict' => null, 'verdict_note' => null,
                        'created_at' => '2026-08-15T07:00:00+00:00',
                    ],
                ],
                'actions' => [[
                    'title' => 'press-ups', 'description' => null, 'strategy_version' => 2,
                    'recurrence' => 'daily', 'schedule_kind' => 'clock', 'anchor' => null,
                    'status' => 'active',
                    'series_started_at' => '2026-08-15T07:00:00+00:00',
                    'routine' => [],
                    'occurrences' => [[
                        'scheduled_for' => '2026-08-16T07:00:00+00:00',
                        'fired_at' => '2026-08-16T07:00:00+00:00',
                        'outcome' => [
                            'outcome' => 'failed',
                            'reason' => '  slept through it  ',
                            'context' => 'alarm went off, I turned it off in my sleep',
                            'context_fields' => ['mood' => 'tired'],
                            'logged_at' => '2026-08-16T20:00:00+00:00',
                        ],
                        'sets' => [],
                    ]],
                ]],
                'notes' => [['body' => 'easier on days I sleep well', 'noted_at' => '2026-08-17T09:00:00+00:00']],
                'reflections' => [[
                    'scope' => 'loop', 'content' => 'the cue is the problem, not the response',
                    'window_start' => null, 'window_end' => null,
                    'events_count' => 12, 'created_at' => '2026-08-20T09:00:00+00:00',
                ]],
            ]],
        ];
    }

    public function test_it_renders_a_loop_with_two_versions_and_a_verdict(): void
    {
        $markdown = (new MarkdownRecordFormatter)->render($this->record());

        $this->assertStringContainsString('# morning press-ups', $markdown);
        $this->assertStringContainsString('the kettle clicks off', $markdown);
        $this->assertStringContainsString('Version 1', $markdown);
        $this->assertStringContainsString('Version 2', $markdown);
        $this->assertStringContainsString('abandoned', $markdown);
        $this->assertStringContainsString('the kettle is not a reliable cue on weekends', $markdown);
    }

    public function test_it_carries_a_failure_reason_verbatim(): void
    {
        $markdown = (new MarkdownRecordFormatter)->render($this->record());

        // The stored text had surrounding whitespace and keeps it.
        $this->assertStringContainsString('  slept through it  ', $markdown);
    }

    public function test_it_carries_the_outcome_context(): void
    {
        $markdown = (new MarkdownRecordFormatter)->render($this->record());

        // `context` is what LogOutcomeTool calls "the primary record" — the
        // mechanics of what happened. Prose that drops it is not the notebook.
        $this->assertStringContainsString(
            'alarm went off, I turned it off in my sleep',
            $markdown,
        );
    }

    public function test_it_never_scores_the_record(): void
    {
        $markdown = strtolower((new MarkdownRecordFormatter)->render($this->record()));

        // No gamification: the notebook reports what happened, it does not grade it.
        foreach (['streak', 'completion rate', '% complete', 'score', 'well done', 'great job'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $markdown);
        }
    }

    public function test_an_empty_record_renders_a_valid_document(): void
    {
        $markdown = (new MarkdownRecordFormatter)->render([
            'exported_at' => '2026-08-30T09:00:00+00:00',
            'user' => ['name' => 'Hector', 'email' => 'h@example.com', 'timezone' => null],
            'loops' => [],
        ]);

        $this->assertStringContainsString('PatYourSelf', $markdown);
        $this->assertStringContainsString('No loops', $markdown);
    }

    public function test_it_renders_the_outcome_context_fields(): void
    {
        $markdown = (new MarkdownRecordFormatter)->render($this->record());

        // `context_fields` is the structured half of the same "complete dump"
        // as `context` — Task 1's review escalated both together.
        $this->assertStringContainsString('mood: tired', $markdown);
    }

    public function test_it_keeps_a_multi_line_reason_and_context_inside_their_list_items(): void
    {
        $record = $this->record();
        $record['loops'][0]['actions'][0]['occurrences'][0]['outcome']['reason']
            = "slept in\nand felt guilty about it";
        $record['loops'][0]['actions'][0]['occurrences'][0]['outcome']['context']
            = "alarm did not go off\nphone was on silent";

        $markdown = (new MarkdownRecordFormatter)->render($record);

        // `reason` and `context` are free-text `<textarea>` fields with no
        // line-count constraint. A continuation line must stay indented under
        // the bullet that introduces it, not detach into an unindented
        // paragraph severed from the occasion it describes.
        $this->assertStringContainsString("- **Reason:** slept in\n    and felt guilty about it", $markdown);
        $this->assertStringContainsString("- **Context:** alarm did not go off\n    phone was on silent", $markdown);
    }

    public function test_it_renders_an_actions_description(): void
    {
        $record = $this->record();
        $record['loops'][0]['actions'][0]['description'] = 'do these before coffee, not after';

        $markdown = (new MarkdownRecordFormatter)->render($record);

        $this->assertStringContainsString('do these before coffee, not after', $markdown);
    }

    public function test_it_renders_each_versions_status(): void
    {
        $markdown = (new MarkdownRecordFormatter)->render($this->record());

        // Without this a reader cannot tell from the prose which version is
        // the one currently running.
        $this->assertStringContainsString('**Status:** superseded', $markdown);
        $this->assertStringContainsString('**Status:** active', $markdown);
    }

    public function test_it_renders_why_a_version_changed(): void
    {
        $markdown = (new MarkdownRecordFormatter)->render($this->record());

        // The whole narrative of a lab notebook: whether a version arose from
        // a stacked success or a restrategize after failure.
        $this->assertStringContainsString('**Changed because:** abandoned', $markdown);
    }

    /**
     * An action is either clock-scheduled or cue-anchored; the two are
     * mutually exclusive. `recurrence` is always null for an anchored
     * action, so printing "Recurrence: one-off" for one is not a gap — it
     * is a false statement about the record.
     */
    public function test_an_anchored_action_is_never_described_as_one_off(): void
    {
        $record = $this->record();
        $record['loops'][0]['actions'][0]['recurrence'] = null;
        $record['loops'][0]['actions'][0]['schedule_kind'] = 'anchored';
        $record['loops'][0]['actions'][0]['anchor'] = 'after I close the laptop';

        $markdown = (new MarkdownRecordFormatter)->render($record);

        $this->assertStringContainsString('**When:** after I close the laptop', $markdown);
        $this->assertStringNotContainsString('one-off', $markdown);
    }

    public function test_it_says_which_experiment_an_action_belonged_to(): void
    {
        $markdown = (new MarkdownRecordFormatter)->render($this->record());

        $this->assertStringContainsString("## Action: press-ups\n\n- **Experiment:** version 2\n", $markdown);
    }

    public function test_a_clock_scheduled_action_still_reports_its_recurrence(): void
    {
        $markdown = (new MarkdownRecordFormatter)->render($this->record());

        $this->assertStringContainsString('**Recurrence:** daily', $markdown);
    }

    /**
     * `anchor` is user text typed into a free-text input (`StoreActionRequest`
     * caps it at 255 chars, but that is a length limit, not a line limit), so
     * it must go through the same continuation-safe path as `reason` and
     * `context` rather than being inlined onto the bullet.
     */
    public function test_a_multi_line_anchor_stays_inside_its_list_item(): void
    {
        $record = $this->record();
        $record['loops'][0]['actions'][0]['recurrence'] = null;
        $record['loops'][0]['actions'][0]['schedule_kind'] = 'anchored';
        $record['loops'][0]['actions'][0]['anchor'] = "after I close the laptop\nand stand up";

        $markdown = (new MarkdownRecordFormatter)->render($record);

        $this->assertStringContainsString("- **When:** after I close the laptop\n  and stand up", $markdown);
    }

    public function test_it_lists_a_gym_actions_routine(): void
    {
        $record = $this->record();
        $record['loops'][0]['workflow'] = 'gym';
        $record['loops'][0]['actions'][0]['routine'] = [
            ['exercise' => 'Barbell Squat', 'equipment' => 'barbell', 'target_sets' => 5, 'target_reps' => 10],
            ['exercise' => 'Nordic curl', 'equipment' => null, 'target_sets' => 1, 'target_reps' => 6],
        ];

        $markdown = (new MarkdownRecordFormatter)->render($record);

        $this->assertStringContainsString("\nbuild · active · gym\n", $markdown);
        $this->assertStringContainsString(
            "### The routine\n\n- **Barbell Squat (barbell):** 5 sets of 10\n- **Nordic curl:** 1 set of 6\n\n",
            $markdown,
        );
    }

    /**
     * Each set is spelled out under its exercise, because a session at 60, 60
     * and 65 is not a session at 60. No weight is not 0kg.
     */
    public function test_it_lists_the_sets_under_the_occasion_they_belong_to(): void
    {
        $record = $this->record();
        $record['loops'][0]['actions'][0]['occurrences'][0]['sets'] = [
            $this->set('Barbell Squat', 'barbell', 10, 62.5),
            $this->set('Nordic curl', null, 6, null),
            $this->set('Barbell Squat', 'barbell', 8, 60.0),
        ];

        $markdown = (new MarkdownRecordFormatter)->render($record);

        $this->assertStringContainsString(
            "  - **Also:** mood: tired\n"
            ."  - **Barbell Squat (barbell):** 62.5kg × 10 / 60kg × 8\n"
            ."  - **Nordic curl:** 6 reps\n",
            $markdown,
        );
        $this->assertStringNotContainsString(' 0kg', $markdown);
    }

    public function test_an_occasion_nobody_logged_still_shows_its_sets(): void
    {
        $record = $this->record();
        $record['loops'][0]['actions'][0]['occurrences'][0]['outcome'] = null;
        $record['loops'][0]['actions'][0]['occurrences'][0]['sets'] = [
            $this->set('Nordic curl', null, 1, null),
        ];

        $markdown = (new MarkdownRecordFormatter)->render($record);

        $this->assertStringContainsString("— not logged\n  - **Nordic curl:** 1 rep\n", $markdown);
    }

    /** The same movement with other equipment is another exercise. */
    public function test_exercises_that_share_a_name_are_kept_apart(): void
    {
        $record = $this->record();
        $record['loops'][0]['actions'][0]['occurrences'][0]['sets'] = [
            $this->set('Bench press', 'barbell', 5, 80.0),
            $this->set('Bench press', 'dumbbell', 10, 30.0),
        ];

        $markdown = (new MarkdownRecordFormatter)->render($record);

        $this->assertStringContainsString("  - **Bench press (barbell):** 80kg × 5\n", $markdown);
        $this->assertStringContainsString("  - **Bench press (dumbbell):** 30kg × 10\n", $markdown);
    }

    public function test_an_action_without_a_routine_has_no_routine_section(): void
    {
        $this->assertStringNotContainsString(
            'The routine',
            (new MarkdownRecordFormatter)->render($this->record()),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function set(string $exercise, ?string $equipment, int $reps, ?float $weight): array
    {
        return [
            'exercise' => $exercise, 'equipment' => $equipment, 'set_number' => 1,
            'reps' => $reps, 'weight_kg' => $weight, 'recorded_at' => '2026-08-16T07:10:00+00:00',
        ];
    }

    /**
     * `cue`, `craving`, `response` and `reward` are free-text `<textarea>`
     * values validated only `max:2000` (StoreIntentionRequest) — reachable
     * from the MCP `create-loop` conversation where multi-sentence values
     * are normal. A newline must not detach the remainder into a floating
     * paragraph above `## Experiments`, in the four fields that define the
     * loop.
     */
    public function test_a_multi_line_cue_stays_inside_its_list_item(): void
    {
        $record = $this->record();
        $record['loops'][0]['chain']['cue'] = "the kettle clicks off\nand the room goes quiet";

        $markdown = (new MarkdownRecordFormatter)->render($record);

        $this->assertStringContainsString("- **Cue:** the kettle clicks off\n  and the room goes quiet", $markdown);
    }
}
