<?php

namespace App\Models;

use App\Models\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProcessParty extends Model
{
    use HasFactory, HasUuids, BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'process_id',
        'person_id',
        'role',
        'notes',
    ];

    public function process()
    {
        return $this->belongsTo(Process::class);
    }

    public function person()
    {
        return $this->belongsTo(Person::class);
    }
}
