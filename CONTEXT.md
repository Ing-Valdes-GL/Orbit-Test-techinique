# CONTEXT.md

Contexte de travail pour ce dépôt. À lire avant toute intervention.

---

## Situation

Test technique en conditions réelles, sur place, durée totale 4 heures.
Poste visé : développeur Laravel junior/mid chez ORBIT SARL (Douala, Cameroun).
L'usage de l'IA est explicitement autorisé par l'entreprise.

Le dossier d'analyse (phase A) est déjà rédigé et validé : voir `analysis/README.md`.
Il fait autorité. Le modèle de données, les hypothèses et les règles d'autorisation
qui y figurent ne doivent pas être réinventés — ils doivent être implémentés tels quels.

---

## Profil du développeur

Stack principale : JavaScript/TypeScript, React, Next.js, Node.js, PostgreSQL, Supabase.
Laravel et PHP ne sont pas sa stack quotidienne. Il lit et modifie du PHP sans difficulté
mais ne connaît pas les conventions Laravel par cœur.

Conséquence directe sur la manière de travailler :

- Commente les choix propres à Laravel (route model binding, découverte automatique des
  policies, `$fillable`, `sometimes` en validation) en une ligne, dans le code.
- Ne produis pas de code qu'il ne pourrait pas expliquer à un évaluateur. La simplicité
  lisible prime sur l'élégance idiomatique.
- Évite les abstractions non demandées : pas de repository pattern, pas de couche services,
  pas de traits maison, pas de packages tiers au-delà de Sanctum.

---

## Environnement

- PHP 8.2+, Laravel 11+
- Base : **SQLite** (`DB_CONNECTION=sqlite`, fichier `database/database.sqlite`)
  Choix assumé pour supprimer toute dépendance d'environnement. Aucune requête ne doit être
  spécifique au moteur : le passage à MySQL doit se faire en changeant uniquement `.env`.
- Authentification : Laravel Sanctum, jetons d'API
- Windows, terminal PowerShell

---

## Le besoin (extrait de l'énoncé)

Application interne permettant aux équipes de suivre leurs projets et les tâches associées.

- US01 Connexion
- US02 Création de projet
- US03 Consultation des projets accessibles
- US04 Création de tâches avec priorité et assignation, par le responsable du projet
- US05 Mise à jour du statut d'une tâche par l'utilisateur assigné
- US06 Filtrage des tâches par statut, priorité et personne assignée
- US07 Cloisonnement : aucun accès aux projets et tâches auxquels on n'appartient pas
- US08 Nombre de tâches terminées par utilisateur

---

## Modèle de données à implémenter

Reprendre exactement `analysis/README.md`, section 6.

```
users
  id, name, email (unique), password, timestamps

projects
  id, name, description (nullable), owner_id -> users.id
  deleted_at (soft delete), timestamps

project_user                       (table pivot d'appartenance)
  id, project_id -> projects.id (cascade)
  user_id -> users.id (cascade)
  role (member | manager)
  unique(project_id, user_id), timestamps

tasks
  id
  project_id       -> projects.id   cascadeOnDelete
  assigned_user_id -> users.id      nullable, nullOnDelete
  title (requis), description (nullable)
  status    TODO | IN_PROGRESS | DONE          défaut TODO
  priority  LOW | MEDIUM | HIGH | CRITICAL     défaut MEDIUM
  due_date (nullable)
  completed_at (nullable)
  timestamps
  index(project_id, status), index(assigned_user_id)
```

Points à ne pas modifier sans me demander :

- `completed_at` est indispensable : l'US08 porte sur les tâches passées à DONE **durant une
  période**, pas sur celles actuellement au statut DONE.
- Le responsable est porté par `owner_id` sur le projet, pas par une valeur du champ `role`
  de la table pivot.
- Suppression d'un utilisateur : **mise à null** de l'assignation, jamais de cascade.
  L'historique de travail ne doit pas être perdu.

---

## Règles d'autorisation (US07 — 15 points au barème)

À implémenter dans `ProjectPolicy` et `TaskPolicy`, jamais dupliquées dans les contrôleurs.

Projet
- consulter : responsable ou membre
- créer : tout utilisateur authentifié
- modifier, supprimer, gérer les membres : responsable uniquement

Tâche
- consulter : membre du projet
- créer, supprimer : responsable du projet
- modifier tous les champs : responsable du projet ou utilisateur assigné
- modifier le statut seul : utilisateur assigné ou responsable

Règles complémentaires à faire respecter côté serveur
- une tâche ne peut être assignée qu'à un membre du projet (validation, code 422)
- le passage à DONE renseigne `completed_at` ; tout autre statut le remet à null
- le filtrage par appartenance se fait **dans la requête SQL**, jamais après chargement en
  mémoire. Une ligne interdite ne doit jamais être chargée.

---

## Routes attendues

```
POST   /api/login
POST   /api/logout
GET    /api/me

GET    /api/projects
POST   /api/projects
GET    /api/projects/{project}
PATCH  /api/projects/{project}
DELETE /api/projects/{project}

GET    /api/projects/{project}/tasks     ?status=&priority=&assigned_user_id=
POST   /api/projects/{project}/tasks
GET    /api/tasks/{task}
PATCH  /api/tasks/{task}
PATCH  /api/tasks/{task}/status
DELETE /api/tasks/{task}
```

Codes HTTP : 200 lecture, 201 création, 204 suppression, 401 non authentifié,
403 interdit, 404 introuvable, 422 données invalides.

---

## Requête d'agrégation demandée (US08)

Les 5 utilisateurs ayant terminé le plus de tâches durant les 30 derniers jours.
Colonnes attendues : `user_id`, `user_name`, `completed_tasks`.
S'appuyer sur `status = DONE` **et** `completed_at >= now()->subDays(30)`.

Prévoir aussi une démonstration de l'évitement du N+1 : `Project::withCount('tasks')`
pour un comptage, `with()` pour un chargement anticipé des relations.

---

## Conventions de travail

- Travailler par blocs, et **attendre ma validation entre chaque bloc**. Ne pas enchaîner
  toute l'implémentation d'un coup.
- Ordre : migrations et modèles → seeders → authentification Sanctum → policies →
  API projets → API tâches et filtres → requête d'agrégation.
- Après chaque bloc, indiquer en deux lignes ce qui a été fait et ce qui reste.
- Ne jamais lancer `php artisan migrate:fresh` sans me prévenir.
- Ne pas toucher à `analysis/` : ce dossier est un livrable déjà finalisé.
- Ne pas créer de fichiers non demandés.
- Signaler tout écart par rapport au dossier d'analyse plutôt que de le corriger seul.

---

## Ce qui est évalué (barème sur 100)

| Critère | Points |
|---|---|
| Analyse fonctionnelle | 10 |
| User stories, critères d'acceptation, hypothèses | 10 |
| Modélisation et conception | 5 |
| Migrations, modèles, Eloquent | 15 |
| Authentification et autorisations | 15 |
| API REST et qualité Laravel | 30 |
| Debugging et raisonnement | 15 |
| Docker, tests, industrialisation | +10 bonus |

L'énoncé précise qu'une solution partielle mais cohérente, sécurisée et bien documentée est
préférée à une solution complète mais fragile. Priorité absolue aux policies et à la
validation. Si le temps manque, abandonner dans cet ordre : Docker, tests, suppression des
ressources, pagination.

---

## Livrables finaux

- dépôt Git avec un historique de plusieurs commits lisibles
- `analysis/README.md` et le schéma de données (déjà faits)
- `README.md` à la racine : installation, lancement, architecture, choix techniques,
  hypothèses, limitations assumées
- migrations, factories, seeders
- `.env` absent du dépôt, `.env.example` présent
