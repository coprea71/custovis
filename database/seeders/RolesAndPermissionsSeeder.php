<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Default grants for the "agent" / "technician" roles. Applied only when a permission is
     * created for the first time, so re-running the seeder (sync migrations)
     * never re-grants something an admin revoked from the role afterwards.
     */
    private const AGENT_DEFAULTS = [
        'kb.articles.view',
        'kb.articles.create',
        'chat.channels.view',
        'chat.global.post',
        'chat.direct.create',
        'appointments.view.team',
        'time.track',
    ];

    private const TECHNICIAN_DEFAULTS = [
        'appointments.view.own',
    ];

    /**
     * Base roles/permissions for the foundation layer. Modules add their
     * own permission slugs when their feature work lands.
     */
    public function run(): void
    {
        $slugs = [
            'system.maintain',
            'team.manage',
            'team.api_keys.manage',
            'team.git_issues.manage',
            'mailboxes.manage',
            'team.whatsapp.manage',
            'service_catalog.manage',
            'team.ai.manage',
            'team.auto_mails.manage',
            'system.settings.manage',
            'dashboard.management.view',
            'kb.articles.view',
            'kb.articles.create',
            'kb.articles.manage',
            'kb.categories.manage',
            'chat.channels.view',
            'chat.global.post',
            'chat.direct.create',
            'dispatch.manage',
            'technicians.manage',
            'appointments.view.own',
            'appointments.view.team',
            'erp.customer.view',
            'team.erp.manage',
            'tickets.view.all',
            'compliance.manage',
            'users.manage',
            'roles.manage',
            'customers.manage',
            'changes.approve',
            'sla.manage',
            'cmdb.manage',
            'modules.manage',
            'time.track',
            'invoices.manage',
            'spam.manage',
            'mcp:knowledgebase.read',
            'mcp.oauth_clients.manage',
        ];

        $existing = Permission::query()->where('guard_name', 'web')->pluck('name')->all();

        $permissions = collect($slugs)->map(
            fn (string $slug) => Permission::findOrCreate($slug, 'web')
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $systemAdmin = Role::findOrCreate('system_admin', 'web');
        $systemAdmin->syncPermissions($permissions);

        Role::findOrCreate('agent', 'web')->givePermissionTo(array_values(array_diff(self::AGENT_DEFAULTS, $existing)));
        Role::findOrCreate('technician', 'web')->givePermissionTo(array_values(array_diff(self::TECHNICIAN_DEFAULTS, $existing)));
    }
}
