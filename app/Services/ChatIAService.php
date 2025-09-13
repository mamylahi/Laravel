<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatAutomation;
use App\Models\Produit;
use App\Models\Commande;
use App\Models\User;
use App\Models\Pack;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ChatIAService
{
    private array $context = [];
    private ChatConversation $conversation;

    public function __construct()
    {
        $this->initializeAutomations();
    }

    /**
     * Traiter un message utilisateur et générer une réponse
     */
    public function processMessage(string $message, int $userId, ?int $conversationId = null): array
    {
        try {
            // Récupérer ou créer la conversation
            $this->conversation = $this->getOrCreateConversation($userId, $conversationId);

            // Sauvegarder le message utilisateur
            $userMessage = $this->conversation->addMessage('user', $message);

            // Analyser le message et détecter les intentions
            $intent = $this->analyzeIntent($message);

            // Exécuter les actions automatisées
            $actionResults = $this->executeAutomations($message, $intent);

            // Générer la réponse de l'assistant
            $response = $this->generateResponse($intent, $actionResults, $message);

            // Sauvegarder la réponse de l'assistant
            $assistantMessage = $this->conversation->addMessage(
                'assistant',
                $response['content'],
                $response['metadata'] ?? [],
                $actionResults
            );

            return [
                'success' => true,
                'conversation_id' => $this->conversation->id,
                'message' => $assistantMessage,
                'actions_executed' => $actionResults
            ];

        } catch (\Exception $e) {
            Log::error('Erreur Chat IA: ' . $e->getMessage());

            return [
                'success' => false,
                'error' => 'Désolé, une erreur s\'est produite. Veuillez réessayer.',
                'conversation_id' => $this->conversation->id ?? null
            ];
        }
    }

    /**
     * Récupérer ou créer une conversation
     */
    private function getOrCreateConversation(int $userId, ?int $conversationId): ChatConversation
    {
        if ($conversationId) {
            $conversation = ChatConversation::where('id', $conversationId)
                ->where('user_id', $userId)
                ->first();

            if ($conversation) {
                return $conversation;
            }
        }

        return ChatConversation::create([
            'user_id' => $userId,
            'title' => 'Nouvelle conversation',
            'status' => 'active'
        ]);
    }

    /**
     * Analyser l'intention du message
     */
    private function analyzeIntent(string $message): array
    {
        $message = strtolower($message);
        $intent = [
            'type' => 'general',
            'entities' => [],
            'confidence' => 0.5
        ];

        // Détection des intentions principales
        $intentions = [
            'create_product' => ['créer produit', 'ajouter produit', 'nouveau produit'],
            'create_pack' => ['créer pack', 'ajouter pack', 'nouveau pack'],
            'view_orders' => ['voir commandes', 'commandes récentes', 'liste commandes'],
            'view_products' => ['voir produits', 'liste produits', 'produits disponibles'],
            'view_stats' => ['statistiques', 'stats', 'chiffres', 'performance'],
            'search' => ['rechercher', 'chercher', 'trouver'],
            'help' => ['aide', 'help', 'comment', 'que peux-tu faire']
        ];

        foreach ($intentions as $intentType => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($message, $keyword)) {
                    $intent['type'] = $intentType;
                    $intent['confidence'] = 0.8;
                    break 2;
                }
            }
        }

        // Extraction d'entités (nombres, noms, etc.)
        $intent['entities'] = $this->extractEntities($message);

        return $intent;
    }

    /**
     * Extraire les entités du message
     */
    private function extractEntities(string $message): array
    {
        $entities = [];

        // Extraire les nombres
        preg_match_all('/\d+(?:\.\d+)?/', $message, $numbers);
        if (!empty($numbers[0])) {
            $entities['numbers'] = $numbers[0];
        }

        // Extraire les noms de produits potentiels
        $products = Produit::pluck('nom')->toArray();
        foreach ($products as $productName) {
            if (str_contains(strtolower($message), strtolower($productName))) {
                $entities['products'][] = $productName;
            }
        }

        return $entities;
    }

    /**
     * Exécuter les automatisations
     */
    private function executeAutomations(string $message, array $intent): array
    {
        $results = [];
        $automations = ChatAutomation::where('is_active', true)->get();

        foreach ($automations as $automation) {
            if ($automation->matches($message)) {
                try {
                    $result = $this->executeAutomation($automation, $intent, $message);
                    if ($result) {
                        $results[] = [
                            'automation' => $automation->name,
                            'action' => $automation->action_type,
                            'result' => $result
                        ];
                    }
                } catch (\Exception $e) {
                    Log::error("Erreur automation {$automation->name}: " . $e->getMessage());
                    $results[] = [
                        'automation' => $automation->name,
                        'action' => $automation->action_type,
                        'error' => $e->getMessage()
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * Exécuter une automatisation spécifique
     */
    private function executeAutomation(ChatAutomation $automation, array $intent, string $message): ?array
    {
        switch ($automation->action_type) {
            case 'query':
                return $this->executeQuery($automation, $intent);

            case 'create':
                return $this->executeCreate($automation, $intent, $message);

            case 'stats':
                return $this->executeStats($automation);

            case 'search':
                return $this->executeSearch($automation, $intent, $message);

            default:
                return null;
        }
    }

    /**
     * Exécuter une requête
     */
    private function executeQuery(ChatAutomation $automation, array $intent): array
    {
        $config = $automation->action_config;
        $model = $config['model'] ?? null;

        switch ($model) {
            case 'produits':
                $data = Produit::with('categorie')->take(10)->get();
                return ['type' => 'products', 'data' => $data];

            case 'commandes':
                $data = Commande::with(['user', 'commandeProduits.produit'])
                    ->latest()
                    ->take(10)
                    ->get();
                return ['type' => 'orders', 'data' => $data];

            case 'packs':
                $data = Pack::with('produits')->take(10)->get();
                return ['type' => 'packs', 'data' => $data];

            default:
                return ['type' => 'error', 'message' => 'Modèle non supporté'];
        }
    }

    /**
     * Exécuter une création
     */
    private function executeCreate(ChatAutomation $automation, array $intent, string $message): array
    {
        // Pour la démo, on simule la création
        // En production, vous pourriez analyser le message pour extraire les données

        $config = $automation->action_config;
        $model = $config['model'] ?? null;

        switch ($model) {
            case 'produit':
                // Simulation - en réalité, vous analyseriez le message pour extraire les données
                return [
                    'type' => 'create_simulation',
                    'model' => 'produit',
                    'message' => 'Pour créer un produit, j\'aurais besoin de plus d\'informations : nom, prix, catégorie, etc.'
                ];

            case 'pack':
                return [
                    'type' => 'create_simulation',
                    'model' => 'pack',
                    'message' => 'Pour créer un pack, j\'aurais besoin du nom, prix, et des produits à inclure.'
                ];

            default:
                return ['type' => 'error', 'message' => 'Type de création non supporté'];
        }
    }

    /**
     * Exécuter des statistiques
     */
    private function executeStats(ChatAutomation $automation): array
    {
        $stats = [
            'total_produits' => Produit::count(),
            'total_commandes' => Commande::count(),
            'total_packs' => Pack::count(),
            'total_users' => User::count(),
            'commandes_du_jour' => Commande::whereDate('created_at', today())->count(),
            'chiffre_affaires_mensuel' => Commande::whereMonth('created_at', now()->month)
                ->sum('total')
        ];

        return ['type' => 'stats', 'data' => $stats];
    }

    /**
     * Exécuter une recherche
     */
    private function executeSearch(ChatAutomation $automation, array $intent, string $message): array
    {
        $searchTerm = $this->extractSearchTerm($message);
        $config = $automation->action_config;
        $model = $config['model'] ?? 'produits';

        switch ($model) {
            case 'produits':
                $results = Produit::where('nom', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('description', 'LIKE', "%{$searchTerm}%")
                    ->take(5)
                    ->get();
                break;

            case 'packs':
                $results = Pack::where('nom', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('description', 'LIKE', "%{$searchTerm}%")
                    ->take(5)
                    ->get();
                break;

            default:
                $results = collect();
        }

        return [
            'type' => 'search_results',
            'model' => $model,
            'term' => $searchTerm,
            'data' => $results
        ];
    }

    /**
     * Extraire le terme de recherche du message
     */
    private function extractSearchTerm(string $message): string
    {
        // Supprimer les mots de commande courants
        $cleanMessage = str_replace([
            'rechercher', 'chercher', 'trouver', 'trouve', 'recherche',
            'produit', 'pack', 'dans', 'les', 'le', 'la', 'un', 'une'
        ], '', strtolower($message));

        return trim($cleanMessage);
    }

    /**
     * Générer la réponse de l'assistant
     */
    private function generateResponse(array $intent, array $actionResults, string $originalMessage): array
    {
        $response = [
            'content' => '',
            'metadata' => [
                'intent' => $intent,
                'timestamp' => now()
            ]
        ];

        if (empty($actionResults)) {
            $response['content'] = $this->getDefaultResponse($intent['type'], $originalMessage);
        } else {
            $response['content'] = $this->formatActionResults($actionResults);
        }

        return $response;
    }

    /**
     * Réponse par défaut selon l'intention
     */
    private function getDefaultResponse(string $intentType, string $message): string
    {
        switch ($intentType) {
            case 'help':
                return "Bonjour ! Je peux vous aider avec :\n" .
                    "• Voir vos produits, commandes et packs\n" .
                    "• Obtenir des statistiques\n" .
                    "• Rechercher des éléments\n" .
                    "• Automatiser certaines tâches\n\n" .
                    "Essayez par exemple : 'montre-moi les commandes récentes' ou 'statistiques du mois'";

            case 'general':
                return "Je n'ai pas bien compris votre demande. Pouvez-vous être plus précis ? " .
                    "Tapez 'aide' pour voir ce que je peux faire.";

            default:
                return "Je traite votre demande...";
        }
    }

    /**
     * Formater les résultats des actions
     */
    private function formatActionResults(array $actionResults): string
    {
        $response = "";

        foreach ($actionResults as $result) {
            if (isset($result['error'])) {
                $response .= "❌ Erreur lors de l'exécution de {$result['automation']}: {$result['error']}\n\n";
                continue;
            }

            $data = $result['result'];

            switch ($data['type']) {
                case 'products':
                    $response .= $this->formatProductsResponse($data['data']);
                    break;

                case 'orders':
                    $response .= $this->formatOrdersResponse($data['data']);
                    break;

                case 'packs':
                    $response .= $this->formatPacksResponse($data['data']);
                    break;

                case 'stats':
                    $response .= $this->formatStatsResponse($data['data']);
                    break;

                case 'search_results':
                    $response .= $this->formatSearchResults($data);
                    break;

                case 'create_simulation':
                    $response .= "🔧 " . $data['message'] . "\n\n";
                    break;

                default:
                    $response .= "✅ Action exécutée avec succès\n\n";
            }
        }

        return $response ?: "Action terminée.";
    }

    /**
     * Formater la réponse des produits
     */
    private function formatProductsResponse($products): string
    {
        if ($products->isEmpty()) {
            return "Aucun produit trouvé.\n\n";
        }

        $response = "📦 **Produits trouvés :**\n\n";
        foreach ($products->take(5) as $product) {
            $response .= "• **{$product->nom}** - {$product->prix}€\n";
            if ($product->categorie) {
                $response .= "  Catégorie: {$product->categorie->nom}\n";
            }
            $response .= "  Stock: {$product->stock}\n\n";
        }

        if ($products->count() > 5) {
            $response .= "... et " . ($products->count() - 5) . " autres produits.\n\n";
        }

        return $response;
    }

    /**
     * Formater la réponse des commandes
     */
    private function formatOrdersResponse($orders): string
    {
        if ($orders->isEmpty()) {
            return "Aucune commande trouvée.\n\n";
        }

        $response = "📋 **Commandes récentes :**\n\n";
        foreach ($orders->take(5) as $order) {
            $response .= "• **Commande #{$order->id}** - {$order->total}€\n";
            $response .= "  Client: {$order->user->name}\n";
            $response .= "  Statut: {$order->statut}\n";
            $response .= "  Date: " . $order->created_at->format('d/m/Y H:i') . "\n\n";
        }

        return $response;
    }

    /**
     * Formater la réponse des packs
     */
    private function formatPacksResponse($packs): string
    {
        if ($packs->isEmpty()) {
            return "Aucun pack trouvé.\n\n";
        }

        $response = "📦 **Packs disponibles :**\n\n";
        foreach ($packs->take(5) as $pack) {
            $response .= "• **{$pack->nom}** - {$pack->prix}€\n";
            if ($pack->description) {
                $response .= "  {$pack->description}\n";
            }
            $response .= "  Produits inclus: " . $pack->produits->count() . "\n\n";
        }

        return $response;
    }

    /**
     * Formater la réponse des statistiques
     */
    private function formatStatsResponse($stats): string
    {
        return "📊 **Statistiques de votre boutique :**\n\n" .
            "• Produits: {$stats['total_produits']}\n" .
            "• Commandes: {$stats['total_commandes']}\n" .
            "• Packs: {$stats['total_packs']}\n" .
            "• Utilisateurs: {$stats['total_users']}\n" .
            "• Commandes aujourd'hui: {$stats['commandes_du_jour']}\n" .
            "• CA mensuel: " . number_format($stats['chiffre_affaires_mensuel'], 2) . "€\n\n";
    }

    /**
     * Formater les résultats de recherche
     */
    private function formatSearchResults($data): string
    {
        $results = $data['data'];
        $term = $data['term'];
        $model = $data['model'];

        if ($results->isEmpty()) {
            return "Aucun résultat trouvé pour '{$term}' dans {$model}.\n\n";
        }

        $response = "🔍 **Résultats pour '{$term}' :**\n\n";

        foreach ($results as $item) {
            $response .= "• **{$item->nom}**\n";
            if (isset($item->prix)) {
                $response .= "  Prix: {$item->prix}€\n";
            }
            if (isset($item->description) && $item->description) {
                $response .= "  " . substr($item->description, 0, 100) . "...\n";
            }
            $response .= "\n";
        }

        return $response;
    }

    /**
     * Initialiser les automatisations par défaut
     */
    private function initializeAutomations(): void
    {
        $defaultAutomations = [
            [
                'name' => 'Afficher les produits',
                'trigger' => 'voir produits|liste produits|produits disponibles|afficher produits',
                'action_type' => 'query',
                'target_model' => 'Produit',
                'action_config' => ['model' => 'produits'],
                'description' => 'Affiche la liste des produits disponibles'
            ],
            [
                'name' => 'Afficher les commandes',
                'trigger' => 'voir commandes|liste commandes|commandes récentes|afficher commandes',
                'action_type' => 'query',
                'target_model' => 'Commande',
                'action_config' => ['model' => 'commandes'],
                'description' => 'Affiche les commandes récentes'
            ],
            [
                'name' => 'Afficher les statistiques',
                'trigger' => 'statistiques|stats|chiffres|performance|tableau de bord',
                'action_type' => 'stats',
                'target_model' => null,
                'action_config' => [],
                'description' => 'Affiche les statistiques de la boutique'
            ],
            [
                'name' => 'Rechercher des produits',
                'trigger' => 'rechercher|chercher|trouver',
                'action_type' => 'search',
                'target_model' => 'Produit',
                'action_config' => ['model' => 'produits'],
                'description' => 'Recherche dans les produits'
            ]
        ];

        foreach ($defaultAutomations as $automation) {
            ChatAutomation::firstOrCreate(
                ['name' => $automation['name']],
                $automation
            );
        }
    }
}
