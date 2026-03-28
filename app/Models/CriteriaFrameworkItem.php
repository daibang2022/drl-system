<?php
// app/Models/CriteriaFrameworkItem.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CriteriaFrameworkItem extends Model
{
  protected $fillable = [
    'framework_id',
    'criteria_id',
    'max_points',
    'sort_order',
    'unit_points',
    'unit_limit',
    'right_note'
  ];

  public function framework()
  {
    return $this->belongsTo(CriteriaFramework::class, 'framework_id');
  }
  public function criteria()
  {
    return $this->belongsTo(Criteria::class);
  }
}
