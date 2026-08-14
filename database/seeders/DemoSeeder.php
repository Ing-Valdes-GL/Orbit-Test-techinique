<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Trois utilisateurs. Aucun n'a de "rôle" en soi :
        // le rôle dépend du projet dans lequel on le regarde.
        $awa = User::create([
            'name' => 'Awa Ndongo',
            'email' => 'awa@orbit.cm',
            'password' => Hash::make('password'),
        ]);

        $paul = User::create([
            'name' => 'Paul Etoga',
            'email' => 'paul@orbit.cm',
            'password' => Hash::make('password'),
        ]);

        $marie = User::create([
            'name' => 'Marie Kouam',
            'email' => 'marie@orbit.cm',
            'password' => Hash::make('password'),
        ]);

        // Projet A : Awa responsable, Paul membre. Marie n'y a PAS accès.
        $projetA = Project::create([
            'name' => 'Refonte site institutionnel',
            'description' => 'Migration et refonte du site vitrine.',
            'owner_id' => $awa->id,
        ]);

        $projetA->members()->attach([
            $awa->id  => ['role' => 'manager'],
            $paul->id => ['role' => 'member'],
        ]);

        // Projet B : Paul responsable, Marie membre. Awa n'y a PAS accès.
        // C'est ce croisement qui rend le cloisonnement testable.
        $projetB = Project::create([
            'name' => 'Automatisation facturation',
            'description' => 'Robot RPA de traitement des factures.',
            'owner_id' => $paul->id,
        ]);

        $projetB->members()->attach([
            $paul->id  => ['role' => 'manager'],
            $marie->id => ['role' => 'member'],
        ]);

        // Tâches du projet A
        Task::create([
            'project_id' => $projetA->id,
            'assigned_user_id' => $paul->id,
            'title' => 'Intégrer la page d\'accueil',
            'status' => 'IN_PROGRESS',
            'priority' => 'HIGH',
            'due_date' => now()->addDays(5),
        ]);

        Task::create([
            'project_id' => $projetA->id,
            'assigned_user_id' => $paul->id,
            'title' => 'Migrer les contenus',
            'status' => 'DONE',
            'priority' => 'MEDIUM',
            'completed_at' => now()->subDays(3), // dans la fenêtre de l'US08
        ]);

        Task::create([
            'project_id' => $projetA->id,
            'assigned_user_id' => null, // non assignée : cas prévu par l'analyse
            'title' => 'Rédiger la documentation',
            'status' => 'TODO',
            'priority' => 'LOW',
        ]);

        // Tâches du projet B
        Task::create([
            'project_id' => $projetB->id,
            'assigned_user_id' => $marie->id,
            'title' => 'Configurer l\'OCR',
            'status' => 'DONE',
            'priority' => 'CRITICAL',
            'completed_at' => now()->subDays(1),
        ]);

        Task::create([
            'project_id' => $projetB->id,
            'assigned_user_id' => $marie->id,
            'title' => 'Tester le pipeline ETL',
            'status' => 'DONE',
            'priority' => 'HIGH',
            'completed_at' => now()->subDays(45), // HORS fenêtre : ne doit pas compter
        ]);
    }
}