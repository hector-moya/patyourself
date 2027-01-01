<?php

namespace App\Services\Export;

use Illuminate\Support\Str;

/**
 * The record as prose — the lab notebook you would actually read back.
 *
 * It reports and never grades: no streaks, no completion rates, no scores.
 * An experiment with no planned length is described as open-ended rather than
 * as a countdown, and the user's own words are reproduced exactly, including
 * whatever whitespace they typed.
 */
final readonly class MarkdownRecordFormatter
{
    /**
     * @param  array<string, mixed>  $record
     */
    public function render(array $record): string
    {
        $lines = [
            '# PatYourSelf — the record',
            '',
            "Exported {$record['exported_at']} for {$record['user']['name']} <{$record['user']['email']}>.",
            '',
        ];

        if ($record['loops'] === []) {
            $lines[] = 'No loops yet.';
            $lines[] = '';

            return implode("\n", $lines);
        }

        foreach ($record['loops'] as $loop) {
            $lines = [...$lines, ...$this->loop($loop)];
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $loop
     * @return array<int, string>
     */
    private function loop(array $loop): array
    {
        $lines = [
            "# {$loop['title']}",
            '',
            implode(' · ', array_filter([$loop['type'], $loop['status'], $loop['workflow']])),
            '',
        ];

        if ($loop['description'] !== null) {
            $lines[] = $loop['description'];
            $lines[] = '';
        }

        $lines[] = '## The chain';
        $lines[] = '';
        foreach (['cue' => 'Cue', 'craving' => 'Craving', 'response' => 'Response', 'reward' => 'Reward'] as $key => $label) {
            // `cue`/`craving`/`response`/`reward` are free-text values with
            // no line-count constraint (StoreIntentionRequest validates only
            // `max:2000`), reachable from the MCP `create-loop` conversation
            // where multi-sentence values are normal. Inlining a multi-line
            // value here would detach its continuation into a floating
            // paragraph above `## Experiments` — in the four fields that
            // define the loop.
            $lines = [...$lines, ...$this->bulletWithPrefix('', "**{$label}:** ", (string) ($loop['chain'][$key] ?? '—'))];
        }
        $lines[] = '';

        if ($loop['strategies'] !== []) {
            $lines[] = '## Experiments';
            $lines[] = '';
            foreach ($loop['strategies'] as $strategy) {
                $lines = [...$lines, ...$this->strategy($strategy)];
            }
        }

        foreach ($loop['actions'] as $action) {
            $lines = [...$lines, ...$this->action($action)];
        }

        if ($loop['notes'] !== []) {
            $lines[] = '## Notes';
            $lines[] = '';
            foreach ($loop['notes'] as $note) {
                $lines = [...$lines, ...$this->bulletWithPrefix('', "{$note['noted_at']} — ", (string) $note['body'])];
            }
            $lines[] = '';
        }

        if ($loop['reflections'] !== []) {
            $lines[] = '## Reflections';
            $lines[] = '';
            foreach ($loop['reflections'] as $reflection) {
                $lines[] = "### {$reflection['created_at']}";
                $lines[] = '';
                $lines[] = (string) $reflection['content'];
                $lines[] = '';
            }
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $strategy
     * @return array<int, string>
     */
    private function strategy(array $strategy): array
    {
        $lines = [
            "### Version {$strategy['version']} — intervening at ".($strategy['intervention_point'] ?? 'an unrecorded point'),
            '',
            // Without this a reader cannot tell from the prose which version
            // is the one currently running.
            '- **Status:** '.$strategy['status'],
            ...$this->bulletWithPrefix('', '**Approach:** ', (string) ($strategy['approach'] ?? '—')),
            ...$this->bulletWithPrefix('', '**Rationale:** ', (string) ($strategy['rationale'] ?? '—')),
        ];

        // An open-ended experiment is described, never counted down.
        $lines[] = '- **Review:** '.($strategy['review_at'] ?? 'open-ended');

        if ($strategy['verdict'] !== null) {
            $lines[] = "- **Verdict:** {$strategy['verdict']}";
            if ($strategy['verdict_note'] !== null) {
                $lines = [...$lines, ...$this->bulletWithPrefix('', '**In their words:** ', (string) $strategy['verdict_note'])];
            }
        }

        // The whole narrative of a lab notebook: whether this version arose
        // from a stacked success or a restrategize after a stated failure.
        if ($strategy['change_reason'] !== null) {
            $lines[] = "- **Changed because:** {$strategy['change_reason']}";
        }

        if ($strategy['superseded_reason'] !== null) {
            $lines = [...$lines, ...$this->bulletWithPrefix('', '**Superseded because:** ', (string) $strategy['superseded_reason'])];
        }

        $lines[] = '';

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $action
     * @return array<int, string>
     */
    private function action(array $action): array
    {
        $lines = [
            "## Action: {$action['title']}",
            '',
        ];

        if (($action['description'] ?? null) !== null && $action['description'] !== '') {
            $lines[] = $action['description'];
            $lines[] = '';
        }

        // A new experiment carries the running actions over as copies, so two
        // actions can share a title and differ only in whose results they hold.
        $lines[] = "- **Experiment:** version {$action['strategy_version']}";

        // An action is either clock-scheduled or cue-anchored — never both.
        // `recurrence` is always null for an anchored action, so falling
        // back to "one-off" there would be a false statement about the
        // record, not a gap. The anchor is user-authored free text (a text
        // input, not line-limited by its `max:255` rule), so it goes
        // through the same continuation-safe path as `reason` and `context`.
        if (($action['anchor'] ?? null) !== null) {
            $lines = [...$lines, ...$this->bulletWithPrefix('', '**When:** ', (string) $action['anchor'])];
        } else {
            $lines[] = '- **Recurrence:** '.($action['recurrence'] ?? 'one-off');
        }
        $lines[] = '- **Status:** '.$action['status'];
        $lines[] = '';

        if ($action['routine'] !== []) {
            $lines[] = '### The routine';
            $lines[] = '';
            foreach ($action['routine'] as $row) {
                $target = $row['target_sets'].' '.Str::plural('set', $row['target_sets'])." of {$row['target_reps']}";
                $lines = [...$lines, ...$this->bulletWithPrefix('', '', "**{$this->exercise($row)}:** {$target}")];
            }
            $lines[] = '';
        }

        if ($action['occurrences'] === []) {
            return $lines;
        }

        $lines[] = '### What happened';
        $lines[] = '';

        foreach ($action['occurrences'] as $occurrence) {
            $outcome = $occurrence['outcome'];

            if ($outcome === null) {
                $lines = [
                    ...$lines,
                    "- {$occurrence['scheduled_for']} — not logged",
                    ...$this->sets($occurrence['sets']),
                ];

                continue;
            }

            $lines[] = "- {$occurrence['scheduled_for']} — {$outcome['outcome']}";

            // The reason a strategy did not hold, in the user's own words.
            // Nested under its occasion — like `context` below — rather than
            // inlined onto the line above, because `reason` is a free-text
            // `<textarea>` with no line-count limit and inlining a multi-line
            // value would sever its second line into a detached paragraph.
            if ($outcome['reason'] !== null && $outcome['reason'] !== '') {
                $lines = [...$lines, ...$this->bulletWithPrefix('  ', '**Reason:** ', (string) $outcome['reason'])];
            }

            // The mechanics of what happened, in the user's own words. Indented
            // under its occasion rather than flattened into the line above, so a
            // long account stays readable. Verbatim, like the reason.
            if (($outcome['context'] ?? null) !== null && $outcome['context'] !== '') {
                $lines = [...$lines, ...$this->bulletWithPrefix('  ', '**Context:** ', (string) $outcome['context'])];
            }

            // The structured half of the same free-text record as `context` —
            // dropping it would silently discard data the JSON export carries.
            if (($outcome['context_fields'] ?? null) !== null && $outcome['context_fields'] !== []) {
                $lines[] = '  - **Also:** '.$this->contextFields($outcome['context_fields']);
            }

            $lines = [...$lines, ...$this->sets($occurrence['sets'])];
        }

        $lines[] = '';

        return $lines;
    }

    /**
     * One line per exercise, in the order each was first picked up, with every
     * set spelled out. No totals: what it adds up to is not the record's to say.
     *
     * @param  array<int, array<string, mixed>>  $sets
     * @return array<int, string>
     */
    private function sets(array $sets): array
    {
        $performed = [];

        foreach ($sets as $set) {
            $performed[$this->exercise($set)][] = $set['weight_kg'] === null
                ? $set['reps'].' '.Str::plural('rep', $set['reps'])
                : "{$set['weight_kg']}kg × {$set['reps']}";
        }

        $lines = [];

        foreach ($performed as $exercise => $each) {
            $lines = [...$lines, ...$this->bulletWithPrefix('  ', '', "**{$exercise}:** ".implode(' / ', $each))];
        }

        return $lines;
    }

    /**
     * With its equipment, because the same movement with another kind is
     * another exercise.
     *
     * @param  array<string, mixed>  $row
     */
    private function exercise(array $row): string
    {
        return $row['equipment'] === null ? $row['exercise'] : "{$row['exercise']} ({$row['equipment']})";
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function contextFields(array $fields): string
    {
        $parts = [];

        foreach ($fields as $key => $value) {
            $parts[] = "{$key}: {$value}";
        }

        return implode(', ', $parts);
    }

    /**
     * Wraps a bulleted line whose value may itself contain newlines.
     * `reason`, `context`, note bodies, and several strategy fields are all
     * free-text values with no line-count constraint, so continuation lines
     * are indented to stay inside the same Markdown list item — otherwise a
     * second line detaches into an unindented paragraph, severed from the
     * occasion or version it belongs to.
     *
     * @return array<int, string>
     */
    private function bulletWithPrefix(string $indent, string $prefix, string $value): array
    {
        $rows = explode("\n", $value);
        $lines = ["{$indent}- {$prefix}".array_shift($rows)];

        foreach ($rows as $row) {
            $lines[] = "{$indent}  {$row}";
        }

        return $lines;
    }
}
