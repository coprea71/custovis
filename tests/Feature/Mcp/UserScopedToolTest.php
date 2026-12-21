<?php

namespace Tests\Feature\Mcp;

use App\Models\KnowledgeBaseCategory;
use App\Models\User;
use App\Services\KnowledgeBaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Mcp\Server\Registrar as McpRegistrar;
use Laravel\Passport\Passport;
use Tests\TestCase;

class UserScopedToolTest extends TestCase
{
    use RefreshDatabase;

    public function test_call_without_authentication_is_unauthorized(): void
    {
        $this->rpc('tools/list')->assertUnauthorized();
    }

    public function test_call_without_mcp_use_scope_is_rejected_at_route(): void
    {
        Passport::actingAs(User::factory()->create(['active' => true]), []);

        $this->rpc('tools/list')->assertForbidden();
    }

    public function test_tool_call_without_permission_fails_as_tool_error_not_http_error(): void
    {
        $user = User::factory()->create(['active' => true]);
        Passport::actingAs($user, [McpRegistrar::OAUTH_SCOPE, 'mcp:knowledgebase.read']);

        $this->callToolRaw('search_knowledge_base', ['query' => 'x'])
            ->assertOk()
            ->assertJsonPath('result.isError', true)
            ->assertJsonPath('result.content.0.text', 'Fehlende Berechtigung: mcp:knowledgebase.read.');
    }

    public function test_tool_call_succeeds_for_user_with_permission_and_audits_the_call(): void
    {
        $user = User::factory()->create(['active' => true]);
        $user->givePermissionTo('mcp:knowledgebase.read');
        Passport::actingAs($user, [McpRegistrar::OAUTH_SCOPE, 'mcp:knowledgebase.read']);

        $category = KnowledgeBaseCategory::query()->create(['name' => 'FAQ']);
        app(KnowledgeBaseService::class)->publish(null, [
            'category_id' => $category->id,
            'title' => 'Öffnungszeiten',
            'body' => 'Mo-Fr 9-17 Uhr',
            'visibility' => 'public',
        ], $user);

        $response = $this->callTool('search_knowledge_base', ['query' => 'Öffnungszeiten']);

        $this->assertSame(['Öffnungszeiten'], array_column($response['articles'], 'title'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'mcp.user_tool_called',
            'user_id' => $user->id,
        ]);
    }

    public function test_tool_response_never_contains_customer_pii_field_names(): void
    {
        $user = User::factory()->create(['active' => true]);
        $user->givePermissionTo('mcp:knowledgebase.read');
        Passport::actingAs($user, [McpRegistrar::OAUTH_SCOPE, 'mcp:knowledgebase.read']);

        $response = $this->callTool('search_knowledge_base', ['query' => 'irrelevant']);

        $encoded = json_encode($response);
        foreach (['customer_email', 'customer_name', 'requester_phone', 'ticket_id'] as $piiField) {
            $this->assertStringNotContainsString($piiField, $encoded);
        }
    }

    private function rpc(string $method, array $params = []): TestResponse
    {
        return $this->postJson('/mcp/user', [
            'jsonrpc' => '2.0',
            'id' => uniqid(),
            'method' => $method,
            'params' => (object) $params,
        ], ['Accept' => 'application/json, text/event-stream']);
    }

    private function callToolRaw(string $tool, array $arguments): TestResponse
    {
        return $this->rpc('tools/call', ['name' => $tool, 'arguments' => $arguments]);
    }

    private function callTool(string $tool, array $arguments): array
    {
        $response = $this->callToolRaw($tool, $arguments)->assertOk()->assertJsonPath('result.isError', false);

        return json_decode($response->json('result.content.0.text'), true);
    }
}
