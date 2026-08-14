<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    // Consulter : responsable ou membre. Le responsable est membre par construction
    // (attaché à la pivot dès la création), donc une seule vérification suffit.
    public function view(User $user, Project $project): bool
    {
        return $project->hasMember($user);
    }

    // Créer : tout utilisateur authentifié (US02).
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Project $project): bool
    {
        return $project->isOwnedBy($user);
    }

    public function delete(User $user, Project $project): bool
    {
        return $project->isOwnedBy($user);
    }
}
