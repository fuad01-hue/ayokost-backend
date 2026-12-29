<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallSession extends Model
{
    protected $fillable = [
        'call_id',
        'tenant_name',
        'caller_role',
        'status',
    ];
}
