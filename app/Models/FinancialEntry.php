<?php

namespace App\Models;

use App\Models\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialEntry extends Model
{
    use HasFactory, HasUuids, BelongsToWorkspace;

    protected $fillable = [
        'workspace_id',
        'process_id',
        'type',
        'subtype',
        'description',
        'amount',
        'due_ $date',
        'paid_at',
        'payment_ $method',
        'status',
        'installment_number',
        'total_ installments',
        'parent_entry_id',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'integer',
        'due_ $date' => 'date',
        'paid_at' => 'datetime',
    ];

    public function process()
    {
        return $this->belongsTo(Process::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parentEntry()
    {
        return $this->belongsTo(FinancialEntry::class, 'parent_entry_id');
    }

    public function installments()
    {
        return $this->hasMany(FinancialEntry::class, 'parent_entry_id');
    }
}
