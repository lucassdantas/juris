<?php

namespace App\Models;

use App\Models\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory, HasUuids, BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'process_id',
        'process_event_id',
        'name',
        'file_path',
        'file_disk',
        'file_type',
        'file_size',
        'category',
        'folder',
        'tags',
        'version',
        'uploaded_by',
    ];

    protected $casts = [
        'tags' => 'array',
        'file_size' => 'integer',
        'version' => 'integer',
    ];

    public function process()
    {
        return $this->belongsTo(Process::class);
    }

    public function event()
    {
        return $this->belongsTo(ProcessEvent::class, 'process_event_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
