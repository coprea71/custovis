<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Tests\TestCase;

class GermanMessagesTest extends TestCase
{
    public function test_every_framework_message_has_a_german_counterpart(): void
    {
        foreach (['auth', 'pagination', 'passwords', 'validation'] as $group) {
            $english = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$group}.php");
            $german = require lang_path("de/{$group}.php");
            $missing = array_diff(
                array_keys(Arr::dot(Arr::except($english, ['custom', 'attributes']))),
                array_keys(Arr::dot($german)),
            );

            $this->assertSame([], array_values($missing), $group);
        }
    }

    public function test_messages_name_the_field_in_german(): void
    {
        app()->setLocale('de');

        $errors = validator([], ['description' => 'required', 'form.subject' => 'required'])->errors();

        $this->assertSame('Bitte füllen Sie das Feld „Beschreibung“ aus.', $errors->first('description'));
        $this->assertSame('Bitte füllen Sie das Feld „Betreff“ aus.', $errors->first('form.subject'));
    }
}
