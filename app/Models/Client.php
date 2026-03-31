<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_instansi',
        'client_id',
        'client_secret',
        'status',
    ];

    protected $hidden = [
        'client_secret', // Always hide secret in standard array/JSON serialization
    ];
}
