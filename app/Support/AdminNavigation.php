<?php

namespace App\Support;

use App\Models\User;
use App\Services\ModuleAccess;

/**
 * Single source for the administration menu: the admin layout renders it
 * and the agent layout uses it to decide whether to link to /admin at all.
 */
class AdminNavigation
{
    /**
     * route name => [label, permission, module slug (optional)]
     */
    private const ITEMS = [
        'admin.dashboard' => ['Dashboard', 'dashboard.management.view', 'reporting'],
        'admin.users' => ['Nutzer', 'users.manage'],
        'admin.teams' => ['Teams', 'team.manage'],
        'admin.roles' => ['Rollen', 'roles.manage'],
        'admin.mcp-oauth-clients' => ['MCP-Clients', 'mcp.oauth_clients.manage'],
        'admin.mailboxes.index' => ['Mailboxen', 'mailboxes.manage'],
        'admin.sla' => ['SLA', 'sla.manage'],
        'admin.cmdb' => ['CMDB', 'cmdb.manage', 'cmdb'],
        'admin.service-catalog.index' => ['Service-Katalog', 'service_catalog.manage'],
        'admin.kb.articles.index' => ['Wissensdatenbank', 'kb.articles.manage', 'knowledge-base'],
        'admin.technicians' => ['Techniker', 'technicians.manage', 'field-service'],
        'admin.customers' => ['Kunden', 'customers.manage'],
        'admin.spam' => ['Spam', 'spam.manage'],
        'admin.invoices.settings' => ['Rechnungen', 'invoices.manage', 'invoicing'],
        'admin.compliance' => ['Datenschutz', 'compliance.manage'],
        'admin.modules' => ['Module', 'modules.manage'],
        'admin.settings.theme' => ['Theme', 'system.settings.manage'],
        'admin.system.migrate' => ['System', 'system.maintain'],
        'admin.backup' => ['Datensicherung', 'system.maintain'],
    ];

    /** Menu groups; every item belongs to exactly one. */
    private const GROUPS = [
        'Übersicht' => ['admin.dashboard'],
        'Menschen' => ['admin.users', 'admin.teams', 'admin.roles', 'admin.customers', 'admin.technicians'],
        'Kanäle' => ['admin.mailboxes.index', 'admin.spam', 'admin.mcp-oauth-clients'],
        'Inhalte' => ['admin.kb.articles.index', 'admin.service-catalog.index', 'admin.sla', 'admin.cmdb', 'admin.invoices.settings'],
        'System' => ['admin.modules', 'admin.settings.theme', 'admin.compliance', 'admin.system.migrate', 'admin.backup'],
    ];

    /**
     * @return array<string, array<string, string>> group => (route name => label), empty groups dropped
     */
    public static function grouped(?User $user): array
    {
        $items = self::for($user);

        return collect(self::GROUPS)
            ->map(fn (array $routes) => collect($routes)->filter(fn (string $route) => isset($items[$route]))
                ->mapWithKeys(fn (string $route) => [$route => $items[$route]])->all())
            ->filter()
            ->all();
    }

    /**
     * @return array<string, string> route name => label, only entries the user may open
     */
    public static function for(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return collect(self::ITEMS)
            ->filter(fn (array $item) => $user->can($item[1]) && (! isset($item[2]) || app(ModuleAccess::class)->allows($user, $item[2])))
            ->map(fn (array $item) => $item[0])
            ->all();
    }

    public static function firstRoute(?User $user): ?string
    {
        return array_key_first(self::for($user));
    }
}
