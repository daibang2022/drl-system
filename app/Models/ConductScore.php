<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConductScore extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'points', 'category', 'status'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
