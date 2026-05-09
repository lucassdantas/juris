<?php

namespace App\Models;

use App\Models\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    use HasFactory, HasUuids, BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'process_id',
        'process_event_id',
        'title',
        'type',
        'start_ datetime',
        'end_ datetime',
        'all_day',
        'location',
        'description',
        'alert_before_ days',
        'google_event_id',
        'created_by',
    ];

    protected $casts = [
        'start_ datetime' => 'datetime',
        'end_ datetime' => 'datetime',
        'all_day' => 'boolean',
        'alert_before_ days' => 'array',
    ];

    public function process()
    {
        return $this->belongsTo(Process::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
