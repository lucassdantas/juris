<?php

namespace App\Models;

use App\Models\Traits\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    use HasFactory, HasUuids, BelongsToWorkspace;

    protected $table = 'people';

    protected $fillable = [
        'workspace_id',
        'name',
        'cpf_cnpj',
        'type',
        'email',
        'phone',
        'whatsapp',
        'rg',
        'birth_ $date',
        'profession',
        'nationality',
        'address_zip',
        'address_street',
        'address_number',
        'address_complement',
        'address_neighborhood',
        'address_city',
        'address_state',
        'bank_name',
        'bank_agency',
        'bank_account',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'birth_ $date' => 'date',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function processParties()
    {
        return $this->hasMany(ProcessParty::class);
    }
}
