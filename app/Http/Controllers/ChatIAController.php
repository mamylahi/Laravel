<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatMessageRequest;
use App\Models\ChatConversation;
use App\Models\ChatAutomation;
use App\Services\ChatIAService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ChatIAController extends Controller
{
    protected ChatIAService $chatService;

    public function __construct(ChatIAService $chatService)
    {
        $this->chatService = $chatService;
    }

    /**
     * Envoyer un message au chat IA
     */
    public function sendMessage(ChatMessageRequest $request): JsonResponse
    {
        try {
            $result = $this->chatService->processMessage(
                $request->message,
                auth('api')->id(),
                $request->conversation_id
            );

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Erreur lors du traitement du message'
            ], 500);
        }
    }

    /**
     * Obtenir les conversations de l'utilisateur
     */
    public function getConversations(Request $request): JsonResponse
    {
        $conversations = ChatConversation::where('user_id', auth('api')->id())
            ->with(['messages' => function($query) {
                $query->latest()->take(1);
            }])
            ->orderBy('updated_at', 'desc')
            ->paginate(10);

        return response()->json($conversations);
    }

    /**
     * Obtenir les messages d'une conversation
     */
    public function getConversationMessages(int $conversationId): JsonResponse
    {
        $conversation = ChatConversation::where('id', $conversationId)
            ->where('user_id', auth('api')->id())
            ->with(['messages' => function($query) {
                $query->orderBy('created_at', 'asc');
            }])
            ->first();

        if (!$conversation) {
            return response()->json([
                'error' => 'Conversation non trouvée'
            ], 404);
        }

        return response()->json($conversation);
    }

    /**
     * Créer une nouvelle conversation
     */
    public function createConversation(Request $request): JsonResponse
    {
        $conversation = ChatConversation::create([
            'user_id' => auth('api')->id(),
            'title' => $request->title ?? 'Nouvelle conversation',
            'status' => 'active'
        ]);

        return response()->json($conversation, 201);
    }

    /**
     * Archiver une conversation
     */
    public function archiveConversation(int $conversationId): JsonResponse
    {
        $conversation = ChatConversation::where('id', $conversationId)
            ->where('user_id', auth('api')->id())
            ->first();

        if (!$conversation) {
            return response()->json([
                'error' => 'Conversation non trouvée'
            ], 404);
        }

        $conversation->update(['status' => 'archived']);

        return response()->json([
            'message' => 'Conversation archivée avec succès'
        ]);
    }

    /**
     * Supprimer une conversation
     */
    public function deleteConversation(int $conversationId): JsonResponse
    {
        $conversation = ChatConversation::where('id', $conversationId)
            ->where('user_id', auth('api')->id())
            ->first();

        if (!$conversation) {
            return response()->json([
                'error' => 'Conversation non trouvée'
            ], 404);
        }

        $conversation->delete();

        return response()->json([
            'message' => 'Conversation supprimée avec succès'
        ]);
    }

    /**
     * Obtenir les automatisations disponibles (pour les admins)
     */
    public function getAutomations(): JsonResponse
    {
        if (!auth('api')->user()->isAdmin()) {
            return response()->json([
                'error' => 'Accès non autorisé'
            ], 403);
        }

        $automations = ChatAutomation::orderBy('name')->get();

        return response()->json($automations);
    }

    /**
     * Créer une nouvelle automatisation
     */
    public function createAutomation(Request $request): JsonResponse
    {
        if (!auth('api')->user()->isAdmin()) {
            return response()->json([
                'error' => 'Accès non autorisé'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'trigger' => 'required|string',
            'action_type' => 'required|in:query,create,stats,search,command',
            'target_model' => 'nullable|string',
            'action_config' => 'required|array',
            'description' => 'nullable|string'
        ]);

        $automation = ChatAutomation::create($validated);

        return response()->json($automation, 201);
    }

    /**
     * Mettre à jour une automatisation
     */
    public function updateAutomation(Request $request, int $automationId): JsonResponse
    {
        if (!auth('api')->user()->isAdmin()) {
            return response()->json([
                'error' => 'Accès non autorisé'
            ], 403);
        }

        $automation = ChatAutomation::findOrFail($automationId);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'trigger' => 'sometimes|string',
            'action_type' => 'sometimes|in:query,create,stats,search,command',
            'target_model' => 'nullable|string',
            'action_config' => 'sometimes|array',
            'description' => 'nullable|string',
            'is_active' => 'sometimes|boolean'
        ]);

        $automation->update($validated);

        return response()->json($automation);
    }

    /**
     * Supprimer une automatisation
     */
    public function deleteAutomation(int $automationId): JsonResponse
    {
        if (!auth('api')->user()->isAdmin()) {
            return response()->json([
                'error' => 'Accès non autorisé'
            ], 403);
        }

        $automation = ChatAutomation::findOrFail($automationId);
        $automation->delete();

        return response()->json([
            'message' => 'Automatisation supprimée avec succès'
        ]);
    }

    /**
     * Activer/désactiver une automatisation
     */
    public function toggleAutomation(int $automationId): JsonResponse
    {
        if (!auth('api')->user()->isAdmin()) {
            return response()->json([
                'error' => 'Accès non autorisé'
            ], 403);
        }

        $automation = ChatAutomation::findOrFail($automationId);
        $automation->update(['is_active' => !$automation->is_active]);

        return response()->json([
            'message' => $automation->is_active ? 'Automatisation activée' : 'Automatisation désactivée',
            'automation' => $automation
        ]);
    }

    /**
     * Tester une automatisation
     */
    public function testAutomation(Request $request, int $automationId): JsonResponse
    {
        if (!auth('api')->user()->isAdmin()) {
            return response()->json([
                'error' => 'Accès non autorisé'
            ], 403);
        }

        $automation = ChatAutomation::findOrFail($automationId);
        $testMessage = $request->input('message', 'test');

        $matches = $automation->matches($testMessage);

        return response()->json([
            'automation' => $automation,
            'test_message' => $testMessage,
            'matches' => $matches,
            'trigger_patterns' => explode('|', $automation->trigger)
        ]);
    }

    /**
     * Obtenir l'aide et les commandes disponibles
     */
    public function getHelp(): JsonResponse
    {
        $help = [
            'commands' => [
                [
                    'command' => 'voir produits / liste produits',
                    'description' => 'Affiche la liste des produits disponibles'
                ],
                [
                    'command' => 'voir commandes / commandes récentes',
                    'description' => 'Affiche les commandes récentes'
                ],
                [
                    'command' => 'statistiques / stats / chiffres',
                    'description' => 'Affiche les statistiques de la boutique'
                ],
                [
                    'command' => 'rechercher [terme]',
                    'description' => 'Recherche dans les produits ou packs'
                ],
                [
                    'command' => 'aide / help',
                    'description' => 'Affiche cette aide'
                ]
            ],
            'examples' => [
                'Montre-moi les produits disponibles',
                'Quelles sont les commandes du jour ?',
                'Statistiques de vente',
                'Rechercher pizza',
                'Combien de commandes aujourd\'hui ?'
            ],
            'tips' => [
                'Vous pouvez utiliser un langage naturel',
                'Les commandes ne sont pas sensibles à la casse',
                'Plusieurs mots-clés peuvent déclencher la même action'
            ]
        ];

        return response()->json($help);
    }

    /**
     * Obtenir les suggestions de messages
     */
    public function getSuggestions(): JsonResponse
    {
        $suggestions = [
            'Afficher les produits',
            'Voir les commandes récentes',
            'Statistiques du mois',
            'Rechercher un produit',
            'Commandes en attente',
            'Produits en rupture de stock',
            'Chiffre d\'affaires du jour'
        ];

        return response()->json($suggestions);
    }
}
