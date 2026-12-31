<?php

namespace App\Services\Scheduling;

use DateTimeZone;
use IntlTimeZone;

/**
 * Turns an old timezone name into the modern one for the same place.
 *
 * Browsers still report names IANA has retired: Chrome says `Asia/Calcutta` for
 * all of India. `timezone_identifiers_list()` leaves them out, and a server whose
 * zone files come without them cannot even build a DateTimeZone from one. The
 * modern name works everywhere, so that is the one to store and to offer.
 *
 * The pairs come from ICU, which carries its own copy of them and so answers the
 * same on every server. PHP only exposes them with ICU 74 or later; without that
 * a name is taken as it is, provided this PHP knows it.
 */
final readonly class TimezoneNames
{
    /**
     * The name to store for a zone a browser reported, or null when this PHP
     * could not schedule by it.
     */
    public function modern(string $name): ?string
    {
        if (in_array($name, timezone_identifiers_list(), true)) {
            return $name;
        }

        return $this->replacementFor($name)
            ?? (in_array($name, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true) ? $name : null);
    }

    /**
     * Every old name that has a modern one, keyed by the old.
     *
     * @return array<string, string>
     */
    public function replacements(): array
    {
        if (! $this->canLookUp()) {
            return [];
        }

        $replacements = [];

        foreach (IntlTimeZone::createEnumeration() ?: [] as $name) {
            $modern = $this->replacementFor($name);

            if ($modern !== null && $modern !== $name) {
                $replacements[$name] = $modern;
            }
        }

        return $replacements;
    }

    private function replacementFor(string $name): ?string
    {
        if (! $this->canLookUp()) {
            return null;
        }

        $modern = IntlTimeZone::getIanaID($name);

        return is_string($modern) && in_array($modern, timezone_identifiers_list(), true) ? $modern : null;
    }

    private function canLookUp(): bool
    {
        return method_exists(IntlTimeZone::class, 'getIanaID');
    }
}
