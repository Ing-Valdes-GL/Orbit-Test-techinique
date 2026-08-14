# Dossier d'analyse — Application de suivi de projets et de tâches

## 1. Reformulation du besoin

Orbit souhaite un outil interne de suivi de projets et de tâches. Chaque projet est créé par
un utilisateur qui en devient le responsable et rassemble un ensemble de membres. À
l'intérieur d'un projet, on crée des tâches portant une priorité, un statut et éventuellement
une échéance, assignables à un membre.

Le point le plus sensible est le cloisonnement : un utilisateur ne doit voir et modifier que
ce qui relève des projets dont il fait partie. Cette contrainte doit être vérifiée côté
serveur sur chaque opération, et pas seulement à l'affichage. Le responsable a par ailleurs
besoin d'une vision synthétique de l'activité de son équipe.


## 2. Acteurs

Utilisateur authentifié : consulte les projets dont il est membre et fait évoluer le statut
des tâches qui lui sont assignées.

Responsable de projet : le créateur du projet. Il gère les membres, crée et assigne les
tâches, modifie ou supprime le projet, et accède aux statistiques.

Le rôle est porté par la relation entre un utilisateur et un projet, non par un attribut
global. La même personne peut être responsable d'un projet et simple membre d'un autre.


## 3. Règles métier implicites

Un projet a exactement un responsable, qui en est le créateur et en est membre par
construction.

Une tâche appartient à un seul projet et ne peut pas en changer, pour ne pas ouvrir de brèche
dans le cloisonnement.

Une tâche peut n'être assignée à personne, mais si elle l'est, ce doit être à un membre du
projet.

Le titre est obligatoire, la description et l'échéance ne le sont pas. Une échéance ne peut
pas être antérieure au jour de la création.

Le passage au statut DONE enregistre la date de complétion ; tout autre statut l'efface.


## 4. Questions au client et hypothèses

Chaque hypothèse est réversible : elles sont isolées dans les policies et les règles de
validation, pas dispersées dans le code.

1. Comment un utilisateur rejoint-il un projet, par invitation ou par ajout direct ?
   Hypothèse : ajout direct par le responsable. 

2. Que deviennent les tâches d'un membre retiré du projet ou d'un compte supprimé ?
   Hypothèse : les tâches sont conservées et désassignées. Supprimer ferait perdre
   l'historique de travail de l'équipe, ce qui est inacceptable sur un outil de suivi. D'où
   la mise à null plutôt que la cascade sur cette clé étrangère.

3. La suppression d'un projet est-elle définitive ?
   Hypothèse : suppression logique, réversible. Une suppression accidentelle par un
   responsable est un incident courant, et la restauration coûte peu.

4. Peut-on assigner une tâche à quelqu'un qui n'est pas membre du projet ?
   Hypothèse : non, contrainte validée côté serveur. L'ouvrir reviendrait à transmettre le
   contenu d'une tâche à un utilisateur extérieur au projet.

5. Toutes les transitions de statut sont-elles autorisées ?
   Hypothèse : oui, y compris le retour depuis DONE. Un enchaînement strict gênerait plus
   qu'il n'aiderait, notamment pour rouvrir une tâche marquée terminée par erreur.

6. Dans l'US08, une tâche terminée désigne-t-elle celles actuellement au statut DONE, ou
   celles passées à DONE durant la période ?
   Hypothèse : la seconde lecture. Une tâche terminée il y a six mois ne représente pas
   l'activité récente. C'est ce qui motive le champ completed_at, sans lequel la statistique
   demandée n'est pas calculable. 


## 5. Critères d'acceptation

Pour chaque story, le cas nominal et au moins un cas d'échec. Un critère qui ne décrit que le
chemin heureux ne permet pas de vérifier la sécurité.

### US03 — Consultation des projets

Étant donné un utilisateur connecté, membre des projets A et B mais pas de C
Quand il appelle GET /api/projects
Alors la réponse contient A et B, et ne contient pas C

Étant donné ce même utilisateur
Quand il appelle GET /api/projects/C
Alors la requête est refusée avec un code 403, sans révéler d'information sur le projet

### US04 — Gestion des tâches

Étant donné un responsable du projet A
Quand il crée une tâche avec un titre valide et la priorité HIGH
Alors la tâche est créée dans A avec le statut TODO par défaut
Et la réponse renvoie un code 201
Et la tâche apparaît dans GET /api/projects/A/tasks

Étant donné un utilisateur non membre du projet A
Quand il tente d'y créer une tâche
Alors la requête est refusée avec un code 403 et aucune tâche n'est créée

Étant donné un responsable du projet A
Quand il assigne la tâche à un utilisateur non membre de A
Alors la requête est refusée avec un code 422 précisant que l'utilisateur n'est pas membre

### US05 — Mise à jour du statut

Étant donné un utilisateur assigné à la tâche T
Quand il envoie le statut DONE sur PATCH /api/tasks/T/status
Alors le statut devient DONE et la date de complétion est renseignée

Étant donné un membre du projet non assigné à T et non responsable
Quand il tente de modifier le statut de T
Alors la requête est refusée avec un code 403

Étant donné une tâche au statut DONE
Quand elle repasse à IN_PROGRESS
Alors la date de complétion est remise à null

### US06 — Filtrage

Étant donné un projet A contenant des tâches variées
Quand un membre appelle GET /api/projects/A/tasks?status=IN_PROGRESS&priority=HIGH
Alors la réponse ne contient que les tâches de A répondant aux deux critères

Étant donné un filtre ne correspondant à aucune tâche
Alors la réponse est une liste vide avec un code 200, et non une erreur


## 6. Modèle de données

Voir le diagramme joint : modele-donnees.png

users : id, name, email unique, password haché, timestamps

projects : id, name, description, owner_id vers users, deleted_at, timestamps

project_user : id, project_id, user_id, role, unicité sur le couple, timestamps

tasks : id, project_id vers projects en cascade, assigned_user_id vers users nullable avec
mise à null, title, description, status parmi TODO IN_PROGRESS DONE, priority parmi LOW
MEDIUM HIGH CRITICAL, due_date, completed_at, timestamps. Index sur (project_id, status) et
sur assigned_user_id.

Trois choix à justifier. L'appartenance passe par une table pivot parce qu'un utilisateur
participe à plusieurs projets et réciproquement. Le responsable est en revanche porté par une
clé étrangère sur le projet plutôt que par une valeur du champ role : un projet a exactement
un responsable, et cette vérification est faite à chaque contrôle d'accès, donc autant éviter
une jointure. Enfin, la suppression d'un projet cascade sur ses tâches, alors que la
suppression d'un utilisateur ne fait que désassigner les siennes.

Les index correspondent aux filtres de l'US06 : (project_id, status) sert la requête la plus
fréquente, assigned_user_id sert le filtre par personne et l'agrégation de l'US08.


## 7. Règles d'autorisation côté serveur

Projet. Consulter : responsable ou membre. Créer : tout utilisateur authentifié. Modifier,
supprimer, gérer les membres : responsable uniquement.

Tâche. Consulter : membre du projet. Créer et supprimer : responsable du projet. Modifier
tous les champs : responsable ou utilisateur assigné. Modifier le statut seul : utilisateur
assigné ou responsable.

Un point de méthode. Ces contrôles ne s'appliquent pas uniquement au moment de
l'autorisation, mais aussi dans la requête de lecture : la liste des projets est filtrée
directement en base sur l'appartenance, et non chargée entièrement puis écartée en mémoire.
Une ligne à laquelle l'utilisateur n'a pas droit ne doit jamais être chargée, car c'est ainsi
qu'on évite les fuites lors d'une évolution ultérieure.


## 8. Découpage technique

Models : User, Project, Task. Relations Eloquent et quelques méthodes métier courtes, comme
la vérification d'appartenance réutilisée par les deux policies.

Policies : ProjectPolicy, TaskPolicy. Toutes les règles de la partie 7 sont concentrées ici,
seul endroit où l'on décide qui a le droit de faire quoi.

Controllers/Api : AuthController, ProjectController, TaskController. Courts. Ils autorisent,
délèguent la validation, effectuent l'opération et renvoient une ressource.

Requests : un Form Request par opération d'écriture, portant à la fois validation et
autorisation, pour qu'aucune requête invalide n'atteigne le contrôleur.

Resources : ProjectResource, TaskResource, qui définissent explicitement ce qui sort de
l'API et évitent d'exposer une colonne ajoutée plus tard.

database : migrations, factories et un seeder créant plusieurs projets, plusieurs membres et
des tâches à différents statuts, afin que les contrôles d'accès soient réellement testables.

Pas de couche de services à ce stade : la logique métier tient dans les modèles et les Form
Requests. Si les règles de transition de statut se complexifiaient, c'est le premier endroit
où j'en introduirais une.


## 9. Hors périmètre

Non implémentés et assumés comme tels : le rôle d'administrateur global, le changement de
responsable d'un projet, les notifications d'assignation, les commentaires et l'historique
des modifications. Le modèle actuel les accueillerait sans refonte.
