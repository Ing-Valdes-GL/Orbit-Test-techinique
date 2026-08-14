<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Absent du squelette Laravel 11+ par défaut : nécessaire pour $this->authorize().
    use AuthorizesRequests;
}
