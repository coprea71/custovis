<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use App\Support\AdminNavigation;
use App\Support\SetupChecklist;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cron_step_stays_open_until_the_scheduler_itself_reports(): void
    {
        $this->assertArrayHasKey('admin.system.migrate', SetupChecklist::openSteps());

        Setting::write(SetupChecklist::HEARTBEAT_KEY, now()->subDays(2)->toIso8601String());
        $this->assertArrayHasKey('admin.system.migrate', SetupChecklist::openSteps());

        $this->artisan('schedule:test', ['--name' => 'scheduler:heartbeat']);
        $this->assertArrayNotHasKey('admin.system.migrate', SetupChecklist::openSteps());
    }

    public function test_groups_contain_every_entry_and_setup_steps_are_listed(): void
    {
        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('system_admin');

        $grouped = collect(AdminNavigation::grouped($admin))->collapse()->keys()->sort()->values()->all();

        $this->assertSame(collect(AdminNavigation::for($admin))->keys()->sort()->values()->all(), $grouped);
        $this->actingAs($admin)->get('/admin/users')->assertOk()
            ->assertSee('Menschen')->assertSee('Einrichtung abschließen')->assertSee('Ein E-Mail-Postfach verbinden');
    }
}
