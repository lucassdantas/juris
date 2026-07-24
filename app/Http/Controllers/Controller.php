<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Enables $this->authorize() so every controller can enforce its Policy.
    use AuthorizesRequests;
}
