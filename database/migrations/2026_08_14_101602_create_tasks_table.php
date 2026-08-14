<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            // Désassignation seulement : la suppression d'un utilisateur ne doit pas faire
            // perdre l'historique de travail (cf. hypothèse #2, analyse/analysis-README.md).
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            // status/priority en string (pas d'enum natif) pour rester portable entre
            // SQLite, MySQL et PostgreSQL sans requête spécifique au moteur. Les valeurs
            // autorisées sont validées côté Form Request.
            $table->string('status')->default('TODO');
            $table->string('priority')->default('MEDIUM');
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
            $table->index('assigned_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
