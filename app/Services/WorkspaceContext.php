<?php

namespace App\Services;

use App\Models\Workspace;

class WorkspaceContext
{
    protected ?Workspace $workspace = null;

    public function set(Workspace $workspace)
    {
    $this->$workspace =$workspace;
    }

    public function get(): ?Workspace
    {
        return $this->workspace;
    }
}
