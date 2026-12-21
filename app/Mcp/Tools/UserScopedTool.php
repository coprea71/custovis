<?php

namespace App\Mcp\Tools;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Throwable;

/**
 * Base for MCP tools reachable via OAuth-Anmeldung eines Custovis-Kontos
 * (/mcp/user), als Gegenstück zu TeamScopedTool (API-Key/ApiClient). Jeder
 * Aufruf prüft sowohl den OAuth-Scope des Tokens als auch die
 * Spatie-Permission des Nutzers (Defense-in-Depth) und schreibt wie dort
 * genau einen AuditLog-Eintrag.
 */
abstract class UserScopedTool extends Tool
{
    /**
     * Der Scope (Passport::tokensCan) und die Spatie-Permission, die ein
     * Aufruf dieses Tools voraussetzt — meist derselbe Name, getrennt
     * gehalten, weil ein Scope vom Nutzer beim Konsentieren erteilt wird,
     * eine Permission dagegen vom Admin über Rollen vergeben wird.
     */
    abstract protected function requiredScope(): string;

    /**
     * @return array<string, mixed> structured result for the MCP client
     */
    abstract protected function perform(Request $request, User $user): array;

    public function handle(Request $request): Response
    {
        $user = $this->authorizedUser();

        try {
            $result = $this->perform($request, $user);
            $this->audit($user, true);

            return Response::json($result);
        } catch (ValidationException $e) {
            return $this->fail($user, collect($e->errors())->flatten()->implode(' '));
        } catch (AuthorizationException $e) {
            return $this->fail($user, $e->getMessage());
        } catch (Throwable $e) {
            Log::error('MCP-Nutzer-Tool fehlgeschlagen', ['tool' => $this->name(), 'exception' => $e::class]);
            report($e);

            return $this->fail($user, 'Interner Fehler.');
        }
    }

    private function authorizedUser(): User
    {
        $user = Auth::guard('api')->user();

        if (! $user instanceof User || ! $user->active) {
            throw new AuthorizationException('Nicht angemeldet.');
        }

        $scope = $this->requiredScope();

        // hasPermissionTo(..., 'web') statt can(): auth:api setzt für die
        // Anfrage Auth::shouldUse('api'), worüber Spatie ohne expliziten
        // Guard fälschlich nach Guard "api" statt "web" sucht — Permissions
        // werden aber immer mit Guard "web" angelegt (RolesAndPermissionsSeeder).
        if (! $user->tokenCan($scope) || ! $user->hasPermissionTo($scope, 'web')) {
            throw new AuthorizationException("Fehlende Berechtigung: {$scope}.");
        }

        return $user;
    }

    private function fail(User $user, string $message): Response
    {
        $this->audit($user, false, $message);

        return Response::error($message);
    }

    private function audit(User $user, bool $success, ?string $error = null): void
    {
        AuditLog::record('mcp.user_tool_called', $user, null, null, array_filter([
            'tool' => $this->name(),
            'success' => $success,
            'error' => $error,
        ], fn ($value) => $value !== null));
    }
}
