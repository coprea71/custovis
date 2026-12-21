<?php

namespace App\Mcp\Tools;

use App\Models\KnowledgeBaseArticle;
use App\Models\User;
use App\Services\KnowledgeBaseService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

/**
 * Pilot-Tool des neuen OAuth-Nutzerpfads (/mcp/user): durchsucht dieselben
 * öffentlichen Hilfe-Artikel wie SearchKnowledgeBaseTool (Telefonassistent),
 * hier aber mit den Rechten des angemeldeten Nutzers statt eines
 * Team-API-Keys — keine Kategorie-Whitelist nötig, da KB-Artikel nicht
 * team-gebunden sind und "öffentlich" bereits in der normalen Oberfläche
 * für jeden angemeldeten Mitarbeiter sichtbar ist.
 */
#[Description('Durchsucht die öffentlichen Hilfe-Artikel der Wissensdatenbank.')]
class SearchKnowledgeBaseUserTool extends UserScopedTool
{
    protected string $name = 'search_knowledge_base';

    private const LIMIT = 5;

    private const EXCERPT_LENGTH = 1500;

    public function __construct(private readonly KnowledgeBaseService $knowledgeBase) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Suchbegriff oder Frage')->required(),
        ];
    }

    protected function requiredScope(): string
    {
        return 'mcp:knowledgebase.read';
    }

    protected function perform(Request $request, User $user): array
    {
        $data = $request->validate(['query' => ['required', 'string', 'max:500']]);

        $articles = $this->knowledgeBase->search($data['query'], publicOnly: true)
            ->limit(self::LIMIT)
            ->get();

        return ['articles' => $articles->map(fn (KnowledgeBaseArticle $article) => [
            'title' => $article->title,
            'content' => Str::limit($article->body, self::EXCERPT_LENGTH),
        ])->all()];
    }
}
