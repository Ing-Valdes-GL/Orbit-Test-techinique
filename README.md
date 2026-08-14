# Orbit — API de suivi de projets et de tâches

Test technique Laravel Junior/Mid. API REST permettant à des équipes de gérer des projets
et les tâches associées, avec cloisonnement strict des accès par appartenance.

Le dossier d'analyse (US, hypothèses, modèle de données, règles d'autorisation) est dans
[`analyse/analysis-README.md`](analyse/analysis-README.md) et fait autorité sur les choix
métier. Ce README documente l'installation, l'avancement et les choix techniques.

---

## Stack

- PHP 8.2+, Laravel 12
- SQLite par défaut (`database/database.sqlite`) — choisi pour ne dépendre d'aucun service
  externe à l'installation. Aucune requête n'est spécifique au moteur : passer à MySQL ou
  PostgreSQL se fait uniquement via `.env`.
- Authentification par token via Laravel Sanctum

---

## Installation

```bash
composer install
copy .env.example .env        # PowerShell : Copy-Item .env.example .env
php artisan key:generate
type nul > database\database.sqlite   # crée le fichier SQLite vide
php artisan migrate
php artisan db:seed
php artisan serve
```

> Sur Windows, l'extension PHP `pdo_sqlite` doit être activée dans `php.ini`
> (`extension=pdo_sqlite`, décommentée) sinon la connexion à la base échoue.

Le `DemoSeeder` crée trois utilisateurs et deux projets qui se croisent volontairement,
pour que le cloisonnement (US07) soit vérifiable immédiatement après installation :

| Utilisateur | Mot de passe | Accès |
|---|---|---|
| awa@orbit.cm | password | Responsable du projet "Refonte site institutionnel" |
| paul@orbit.cm | password | Membre du projet A, responsable du projet "Automatisation facturation" |
| marie@orbit.cm | password | Membre du projet B uniquement — n'a pas accès au projet A |

Le projet B contient aussi une tâche terminée il y a 45 jours (hors fenêtre des 30 jours),
volontairement, pour vérifier que l'agrégation de l'US08 ne la compte pas.

---

## Authentification

```
POST /api/login    { "email": "...", "password": "..." }   -> { user, token }
POST /api/logout    (Authorization: Bearer <token>)
GET  /api/me         (Authorization: Bearer <token>)
```

Un identifiant/mot de passe invalide renvoie 422 (convention Laravel — c'est une erreur de
validation des identifiants fournis, pas une absence de token). Un token absent ou révoqué
renvoie 401.

---

## État d'avancement

- [x] Migrations et modèles (`users`, `projects`, `project_user`, `tasks`)
- [x] Seeder de démonstration (`DemoSeeder`)
- [x] Authentification Sanctum (login / logout / me)
- [x] API projets (CRUD + policy)
- [ ] API tâches + filtres
- [ ] Requête d'agrégation US08
- [ ] Docker / tests (bonus)

---

## Architecture

- **Models** : `User`, `Project`, `Task`. `Project` porte deux méthodes métier courtes
  (`isOwnedBy`, `hasMember`) réutilisées par les policies pour ne pas dupliquer la logique
  d'appartenance.
- **Policies** : `ProjectPolicy` (implémentée), `TaskPolicy` (à venir). Toutes les règles
  d'autorisation sont centralisées ici — jamais dans les contrôleurs.
- **Form Requests** : un par opération d'écriture, qui porte à la fois la validation et
  l'autorisation (`authorize()` appelle la policy pour les mises à jour).
- **API Resources** : `ProjectResource` pour ne jamais exposer une colonne interne par
  inadvertance, et pour montrer explicitement le `owner` et le `tasks_count` chargés en
  eager loading (`with()`/`withCount()`), donc sans N+1.
- **Controllers/Api** : courts, ils autorisent, délèguent la validation au Form Request,
  exécutent l'opération et renvoient une Resource.

### Décisions Laravel à signaler (pas évidentes si on ne connaît pas le framework)

- Le squelette Laravel 11+ n'inclut plus le trait `AuthorizesRequests` sur le contrôleur de
  base : je l'ai rajouté dans `app/Http/Controllers/Controller.php` pour pouvoir utiliser
  `$this->authorize()`.
- Par défaut, le middleware `auth` tente de rediriger un invité non authentifié vers une
  route nommée `login` (pensé pour une appli avec des vues). Une API pure n'a pas cette
  route : je l'ai désactivé et j'ai forcé le rendu JSON sur `/api/*` dans
  `bootstrap/app.php`, sinon un appel sans token plantait en 500 au lieu de répondre 401.
- Les policies sont auto-découvertes par Laravel via la convention de nom
  (`App\Models\Project` → `App\Policies\ProjectPolicy`), pas besoin de les enregistrer
  manuellement.

---

## Hypothèses et limitations assumées

Le détail argumenté est dans [`analyse/analysis-README.md`](analyse/analysis-README.md).
Résumé des points qui ont un impact direct sur le code :

- Un membre est ajouté au projet directement par le responsable (pas d'invitation).
- La suppression d'un projet est logique (soft delete), réversible.
- Un utilisateur supprimé désassigne ses tâches au lieu de les supprimer (historique
  conservé).
- Une tâche ne peut être assignée qu'à un membre du projet (contrainte vérifiée côté
  serveur, 422 sinon).
- Toutes les transitions de statut sont autorisées, y compris revenir depuis `DONE`.

Hors périmètre assumé : rôle d'administrateur global, changement de responsable d'un
projet, notifications, commentaires, historique des modifications.

---

## Notes de sécurité pour la mise en production

`APP_DEBUG=true` en local expose la stack trace complète sur les erreurs (y compris les
403/500) — utile en développement, à mettre impérativement à `false` en production.
