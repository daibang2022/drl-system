<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FrameworkSection extends Model
{
    protected $table = 'framework_sections';
    protected $fillable = ['framework_id', 'code', 'title', 'max_points', 'is_negative', 'parent_id', 'level', 'sort_order'];
    public function items()
    {
        return $this->hasMany(\App\Models\FrameworkSectionItem::class, 'section_id');
    }
    public function framework()
    {
        return $this->belongsTo(\App\Models\CriteriaFramework::class, 'framework_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }


}
