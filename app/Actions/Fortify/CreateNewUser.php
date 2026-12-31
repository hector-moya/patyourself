<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\Scheduling\TimezoneNames;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private readonly TimezoneNames $timezones) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'timezone' => $this->timezoneFrom($input),
        ]);
    }

    /**
     * The browser's own IANA zone, sent as a hidden field by the register form.
     *
     * Every schedule in the app is worked out from this, and until it was
     * captured here a new account ran silently on config('app.timezone') until
     * someone thought to visit the timezone settings screen.
     *
     * Deliberately NOT part of the validation rules above: registering must
     * never fail because a browser reported a zone this PHP build does not
     * recognise. Anything unrecognised is simply dropped, and the account falls
     * back to the app default exactly as it did before.
     *
     * An old name such as `US/Pacific` or `Asia/Calcutta`, which browsers do
     * still report, is stored under its modern one: not every server knows the
     * old ones, and dropping them left those accounts with no zone at all.
     *
     * @param  array<string, string>  $input
     */
    private function timezoneFrom(array $input): ?string
    {
        $timezone = $input['timezone'] ?? null;

        if (! is_string($timezone) || $timezone === '') {
            return null;
        }

        return $this->timezones->modern($timezone);
    }
}
