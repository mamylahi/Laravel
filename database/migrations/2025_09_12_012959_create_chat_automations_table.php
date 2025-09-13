<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('chat_automations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trigger'); // Mots-clés ou phrases déclencheurs
            $table->string('action_type'); // 'command', 'query', 'create', 'update', 'delete'
            $table->string('target_model')->nullable(); // Modèle cible (produit, commande, etc.)
            $table->json('action_config'); // Configuration de l'action
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_automations');
    }
};
