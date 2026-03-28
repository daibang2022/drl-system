<?php

// app/Models/Branch.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model {
    protected $table = 'branches';
    protected $fillable = ['department_id','code','name','description','status'];
    public function department(){ return $this->belongsTo(Department::class); }
}
