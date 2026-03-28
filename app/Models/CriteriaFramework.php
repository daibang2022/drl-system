<?php
// app/Models/CriteriaFramework.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CriteriaFramework extends Model
{
    protected $fillable = ['name','description','total_score','academic_year','semester','status'];

    public function items() {
      return $this->hasMany(CriteriaFrameworkItem::class, 'framework_id')
                  ->with('criteria')->orderBy('sort_order');
    }
}
