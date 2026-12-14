<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'template_id',
        'template_name',
        'category',
        'language',
        'status',
        'header',
        'body',
        'footer',
        'buttons',
        'body_variables',
        'header_variables',
        'raw_data',
        'last_synced_at',
    ];

    protected $casts = [
        'buttons' => 'array',
        'body_variables' => 'array',
        'header_variables' => 'array',
        'raw_data' => 'array',
        'last_synced_at' => 'datetime',
    ];
}
