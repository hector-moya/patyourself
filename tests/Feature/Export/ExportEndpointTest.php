<?php

namespace Tests\Feature\Export;

use App\Models\Action;
use App\Models\Exercise;
use App\Models\Intention;
use App\Models\PerformedSet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExportEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_it_downloads_the_record_as_json_by_default(): void
    {
        $user = User::factory()->create();
        Intention::factory()->for($user)->create(['title' => 'morning press-ups']);

        $response = $this->actingAs($user)->get(route('export.show'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/json');
        $this->assertStringContainsString('attachment;', $response->headers->get('content-disposition'));

        $record = json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('morning press-ups', $record['loops'][0]['title']);
    }

    public function test_it_downloads_the_record_as_markdown_when_asked(): void
    {
        $user = User::factory()->create();
        Intention::factory()->for($user)->create(['title' => 'morning press-ups']);

        $response = $this->actingAs($user)->get(route('export.show', ['format' => 'md']));

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
        $this->assertStringContainsString('morning press-ups', $response->streamedContent());
    }

    public function test_an_unknown_format_falls_back_to_json(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('export.show', ['format' => 'pdf']));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/json');
        json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_a_verbatim_failure_reason_survives_the_round_trip(): void
    {
        $reason = '  I skipped it and told myself it was fine  ';

        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create();
        $occurrence = $action->occurrences()->create(['scheduled_for' => now()->subDay()]);
        $occurrence->log()->create([
            'user_id' => $user->id,
            'action_id' => $action->id,
            'outcome' => 'failed',
            'reason' => $reason,
            'logged_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)->get(route('export.show'));

        $record = json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($reason, $record['loops'][0]['actions'][0]['occurrences'][0]['outcome']['reason']);
    }

    #[DataProvider('recordedSets')]
    public function test_a_recorded_set_reaches_the_file(string $format, string $expected): void
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create(['workflow' => 'gym']);
        $action = Action::factory()->for($loop, 'intention')->create();
        PerformedSet::factory()
            ->for($action->occurrences()->create(['scheduled_for' => now()->subDay()]))
            ->for(Exercise::factory()->create(['name' => 'Nordic curl', 'equipment' => 'body only', 'user_id' => $user->id]))
            ->create(['reps' => 6, 'weight' => 62.5]);

        $response = $this->actingAs($user)->get(route('export.show', ['format' => $format]));

        $response->assertOk();
        $this->assertStringContainsString($expected, $response->streamedContent());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function recordedSets(): array
    {
        return [
            'JSON' => ['json', '"weight_kg": 62.5'],
            'Markdown' => ['md', '- **Nordic curl (body only):** 62.5kg × 6'],
        ];
    }

    public function test_a_guest_cannot_export(): void
    {
        $this->get(route('export.show'))->assertRedirect(route('login'));
    }

    public function test_an_empty_account_exports_a_valid_document(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('export.show'));

        $response->assertOk();
        $record = json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame([], $record['loops']);
    }

    /**
     * Nine in the morning on New Year's Day in Melbourne is still the year
     * before in UTC, and a file named for yesterday looks like the wrong one.
     */
    #[DataProvider('formats')]
    public function test_the_file_is_named_for_the_day_it_is_for_the_user(string $format, string $filename): void
    {
        $this->travelTo('2026-12-31T22:00:00+00:00');
        $user = User::factory()->create(['timezone' => 'Australia/Melbourne']);

        $response = $this->actingAs($user)->get(route('export.show', ['format' => $format]));

        $this->assertStringContainsString("filename={$filename}", $response->headers->get('content-disposition'));
        $this->assertStringContainsString('2027-01-01T09:00:00+11:00', $response->streamedContent());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function formats(): array
    {
        return [
            'JSON' => ['json', 'patyourself-2027-01-01.json'],
            'Markdown' => ['md', 'patyourself-2027-01-01.md'],
        ];
    }

    public function test_without_a_timezone_the_file_is_named_for_the_day_in_the_apps_own(): void
    {
        $this->travelTo('2026-12-31T22:00:00+00:00');
        $user = User::factory()->create(['timezone' => null]);

        $response = $this->actingAs($user)->get(route('export.show'));

        $this->assertStringContainsString('patyourself-2026-12-31.json', $response->headers->get('content-disposition'));
    }
}
