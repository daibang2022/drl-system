<?php

// app/Models/SystemLog.php
// app/Models/SystemLog.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemLog extends Model
{
    public $timestamps = false;
    protected $table = 'logs';
    protected $fillable = ['user_id','action','module','description','ip_address','user_agent','status','created_at'];
}
