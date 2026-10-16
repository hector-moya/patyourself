<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The app calls itself PatYourSelf wherever nothing overrides it.
 *
 * `APP_NAME` reaches the browser tab title, the From name on every email and,
 * through `VITE_APP_NAME`, the client bundle — and the starter kit shipped all
 * three as "Laravel". A fresh environment copies `.env.example`, and one with
 * no `APP_NAME` at all falls through to `config/app.php`, so those are the two
 * places a new deploy inherits its name from.
 *
 * A read of the files rather than of `config('app.name')`, because the test run
 * loads whatever the local `.env` says, and that is the one file this guard is
 * not about.
 */
class AppNameTest extends TestCase
{
    public function test_a_fresh_environment_is_named_patyourself(): void
    {
        $template = (string) file_get_contents(__DIR__.'/../../.env.example');

        $this->assertMatchesRegularExpression('/^APP_NAME=PatYourSelf$/m', $template);
    }

    public function test_an_environment_without_a_name_falls_back_to_patyourself(): void
    {
        $config = (string) file_get_contents(__DIR__.'/../../config/app.php');

        $this->assertStringContainsString("env('APP_NAME', 'PatYourSelf')", $config);
    }
}
