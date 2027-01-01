<?php

namespace App\Models;

use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One movement in the catalogue.
 *
 * A row with no `user_id` belongs to the shared imported set; one with a
 * `user_id` is that person's own addition. Deleting an exercise never removes
 * the sets performed against it — history does not vanish because a name was
 * tidied up.
 */
#[Fillable([
    'user_id',
    'external_id',
    'name',
    'category',
    'equipment',
    'force',
    'mechanic',
    'level',
    'primary_muscles',
    'secondary_muscles',
    'instructions',
    'image_path',
])]
class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
    use HasFactory;

    /**
     * Every kind of equipment the imported catalogue uses, in the order a
     * person is offered them. An exercise of their own picks from the same
     * list, so search results read alike whoever added the row.
     *
     * @var list<string>
     */
    public const EQUIPMENT = [
        'barbell',
        'dumbbell',
        'body only',
        'cable',
        'machine',
        'kettlebells',
        'bands',
        'medicine ball',
        'exercise ball',
        'foam roll',
        'e-z curl bar',
        'other',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'primary_muscles' => 'array',
            'secondary_muscles' => 'array',
            'instructions' => 'array',
        ];
    }

    /**
     * The shared catalogue plus this user's own additions, and nobody else's.
     *
     * The two conditions are grouped in their own closure so that composing
     * this scope with any other `where` (e.g. filtering by category) does not
     * let the outer `orWhere` escape the group and pull in every user's rows.
     * Eloquent's local-scope machinery already nests whatever a scope adds
     * before ANDing it to the outer query, but which boolean it uses for that
     * AND is taken from the *first* clause the scope adds — so an ordering as
     * innocuous as `orWhere(...)->orWhereNull(...)` instead of this one would
     * silently reopen the leak with no clause removed at all. The explicit
     * closure makes the grouping unconditional instead of order-dependent.
     *
     * @param  Builder<Exercise>  $query
     */
    #[Scope]
    protected function availableTo(Builder $query, User $user): void
    {
        $query->where(function (Builder $query) use ($user): void {
            $query->whereNull('user_id')->orWhere('user_id', $user->id);
        });
    }

    /**
     * The person's own before the shared ones, each by name. A search stops at
     * twenty, and in plain name order an exercise somebody added can fall off
     * the end, taking with it the only way back to one that is on no routine.
     *
     * @param  Builder<Exercise>  $query
     */
    #[Scope]
    protected function ownFirst(Builder $query): void
    {
        $query->orderByRaw('user_id is null')->orderBy('name')->orderBy('id');
    }

    /**
     * The same movement, as a person would call it: the name ignoring case and
     * stray spaces, and the same equipment. Two things here are called "Bench
     * Press", so the name alone does not settle it.
     *
     * Compared in lower case on both sides because the engines disagree: MySQL
     * ignores case by collation and SQLite does not.
     *
     * @param  Builder<Exercise>  $query
     */
    #[Scope]
    protected function sameAs(Builder $query, string $name, ?string $equipment): void
    {
        $query
            ->whereRaw('lower(name) = ?', [Str::lower(Str::squish($name))])
            ->where('equipment', $equipment);
    }

    /**
     * One row as the routine picker lists it.
     *
     * @return array{id: int, name: string, category: string|null, equipment: string|null, is_own: bool}
     */
    public function toPickerMatch(User $user): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // Two things in this catalogue are called "Bench Press" and differ
            // only by equipment, so the picker needs this to be choosable at all.
            'category' => $this->category,
            'equipment' => $this->equipment,
            'is_own' => $this->user_id === $user->id,
        ];
    }

    /**
     * Whether a routine holds this or a session has sets on it. An archived
     * action keeps its routine, so that counts too.
     */
    public function inUse(): bool
    {
        return ActionExercise::query()->where('exercise_id', $this->id)->exists()
            || PerformedSet::query()->where('exercise_id', $this->id)->exists();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
