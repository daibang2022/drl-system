<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FrameworkSectionItem extends Model
{
     protected $table = 'framework_section_items';
    protected $fillable = ['section_id','criteria_id','max_points','sort_order'];
    public function criteria(){ return $this->belongsTo(\App\Models\Criteria::class); }

    public function section()
    {
        return $this->belongsTo(FrameworkSection::class, 'section_id');
    }

    
}
