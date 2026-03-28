<?php

// app/Models/Department.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

// app/Models/Department.php
class Department extends Model
{
    protected $fillable = ['name','code','type','parent_id'];

    // type: doan_truong | lien_chi | chi_doan
    public function parent(){ return $this->belongsTo(self::class, 'parent_id'); }
    public function children(){ return $this->hasMany(self::class, 'parent_id'); }
}
