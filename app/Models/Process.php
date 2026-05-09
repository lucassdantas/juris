<?php

namespace App\Models;

use App\Models\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Process extends Model
{
    use HasFactory, HasUuids, BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'number',
        'type',
        'status',
        'urgency_level',
        'category_id',
        'court_id',
        'responsible_user_id',
        'citation_date',
        'deadline_date',
        'action_value',
        'description',
        'internal_notes',
        'created_by',
    ];

    protected $casts = [
        'citation_date' => 'date',
        'deadline_date' => 'date',
        'action_value' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }

    public function responsibleUser()
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parties()
    {
        return $this->hasMany(ProcessParty::class);
    }

    public function events()
    {
        return $this->hasMany(ProcessEvent::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function financialEntries()
    {
        return $this->hasMany(FinancialEntry::class);
    }

    public function calendarEvents()
    {
        return $this->hasMany(CalendarEvent::class);
    }
}
