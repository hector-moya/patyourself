<?php

namespace App\Actions;

use App\Models\Intention;
use App\Models\User;
use App\Services\Authoring\AuthoredIntention;
use Illuminate\Support\Facades\DB;

/**
 * Persists a manually-authored loop for a user. The single place the manual
 * create flow writes to the database. Both the web and API controllers call
 * into it so the two surfaces can never drift.
 *
 * When the first experiment comes with the chain, the loop is written through
 * {@see PersistAuthoredIntention} — the same path the MCP `create-loop` tool
 * takes — so a loop authored in the app gets version 1 of its strategy and
 * its first action exactly as one authored in Claude does. Without it, the
 * loop is the bare chain, which can never carry an action.
 */
final readonly class CreateIntention
{
    /** Provenance stamped onto the loop's metadata, as against `mcp-client`. */
    public const AUTHORED_BY = 'user';

    public function __construct(private PersistAuthoredIntention $persist) {}

    /**
     * @param  array<string, mixed>  $data  Validated loop fields.
     */
    public function handle(User $user, array $data): Intention
    {
        if (! isset($data['strategy'])) {
            return $user->intentions()->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'type' => $data['type'],
                'status' => $data['status'] ?? Intention::STATUS_ACTIVE,
                'cue' => $data['cue'],
                'craving' => $data['craving'],
                'response' => $data['response'],
                'reward' => $data['reward'],
                'workflow' => $data['workflow'] ?? null,
                'metadata' => ['authored_by' => self::AUTHORED_BY],
            ]);
        }

        return DB::transaction(function () use ($user, $data): Intention {
            $intention = $this->persist->handle(
                $user,
                AuthoredIntention::fromStructured($this->toAuthoredPayload($data), self::AUTHORED_BY),
                $data['status'] ?? Intention::STATUS_ACTIVE,
            );

            if (($data['workflow'] ?? null) !== null) {
                $intention->update(['workflow' => $data['workflow']]);
            }

            return $intention;
        });
    }

    /**
     * The form sends an action's schedule flat; the authored DTO reads it
     * nested under `schedule`, the shape every authoring path shares.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function toAuthoredPayload(array $data): array
    {
        if (! isset($data['action'])) {
            return $data;
        }

        $data['action'] = [
            'title' => $data['action']['title'],
            'schedule' => [
                'kind' => $data['action']['kind'],
                'time' => $data['action']['time'] ?? null,
                'recurrence' => $data['action']['recurrence'] ?? null,
                'anchor' => $data['action']['anchor'] ?? null,
            ],
        ];

        return $data;
    }
}
