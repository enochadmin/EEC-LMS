<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateRenewal extends Model
{
    protected $fillable = [
        'certificate_id',
        'assigned_module_id',
        'cycle_number',
        'valid_until',
        'status',
        'progress_snapshot',
        'enrolled_at',
    ];

    protected $casts = [
        'cycle_number' => 'integer',
        'valid_until' => 'date',
        'progress_snapshot' => 'array',
        'enrolled_at' => 'datetime',
    ];

    public function certificate()
    {
        return $this->belongsTo(Certificate::class);
    }

    public function assignment()
    {
        return $this->belongsTo(AssignedModule::class, 'assigned_module_id');
    }
}
