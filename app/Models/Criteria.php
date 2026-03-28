<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Criteria extends Model
{
    // ✅ CHỈ ĐỊNH TÊN BẢNG ĐÚNG
    protected $table = 'criteria';

    protected $fillable = [
        'code',
        'name',
        'category',
        'requires_proof',
        'can_self_evaluate',
        'is_automatic',
        'auto_method',
        'auto_config',
        'auto_max_points',
        'sort_order',
        'status'
    ];

    protected $casts = [
        'requires_proof' => 'bool',
        'can_self_evaluate' => 'bool',
        'is_automatic' => 'bool',
        'auto_config' => 'array',
    ];
}
