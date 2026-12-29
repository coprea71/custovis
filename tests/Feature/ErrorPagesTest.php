<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_denied_gate_is_explained_in_german(): void
    {
        $this->withoutVite();
        Route::get('/_verboten', fn () => Gate::authorize('nie'))->middleware('web');

        $this->get('/_verboten')->assertForbidden()
            ->assertSee('Für diese Seite fehlt Ihnen die Berechtigung.')->assertDontSee('This action is unauthorized');
    }

    public function test_unknown_address_explains_itself_in_german_and_offers_a_way_back(): void
    {
        $this->get('/gibt-es-nicht')->assertNotFound()
            ->assertSee('Seite nicht gefunden')->assertSee('Zur Startseite');
    }
}
