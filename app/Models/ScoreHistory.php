<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScoreHistory extends Model {
  public $timestamps = false;
  protected $fillable = ['score_id','user_id','old_points','new_points','old_status','new_status',
    'action','changed_by','reason','created_at'];
}
