<?php

namespace App\Models;

use App\Models\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProcessEvent extends Model
{
    use HasFactory, HasUuids, BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'process_id',
        'type',
        'title',
        'description',
        'event_ $date',
        'generates_deadline',
        'deadline_date',
        'creates_calendar_event',
        'created_by',
    ];

    protected $casts = [
        'event_ $date' => 'datetime',
        'deadline_date' => 'date',
        'generates_deadline' => 'boolean',
        'creates_calendar_event' => 'boolean',
    ];

    public function process()
    {
        return $this->belongsTo(Process::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }
}
