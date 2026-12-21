<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Widerruft die eigenen MCP-OAuth-Autorisierungen (/mcp/user) für einen
 * Client; der Zielnutzer ist immer der angemeldete selbst, nie eine fremde
 * id aus der Anfrage (wie bei AccountNotificationController).
 */
class AccountConnectedAppController extends Controller
{
    public function __invoke(Request $request, string $client): RedirectResponse
    {
        $tokens = $request->user()->tokens()->where('client_id', $client)->where('revoked', false)->get();

        $tokens->each(function ($token): void {
            $token->revoke();
            $token->refreshToken?->revoke();
        });

        if ($tokens->isNotEmpty()) {
            AuditLog::record('mcp.user_connected_app_revoked', $request->user(), null, null, ['client_id' => $client]);
        }

        return redirect()->route('account.security')->with('status', 'connected-app-revoked');
    }
}
