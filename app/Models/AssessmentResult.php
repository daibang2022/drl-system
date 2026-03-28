<?php
// app/Models/AssessmentResult.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentResult extends Model
{
    use HasFactory;

    // Các trường có thể điền vào
    protected $fillable = [
        'assessment_period_id',
        'user_id',
        'department_id',
        'branch_id',
        'total_self_score',
        'total_chi_doan_score',
        'total_lien_chi_score',
        'total_doan_truong_score',
        'total_reviewer_score',
        'conduct_points',
        'final_total',
        'classification',
        'gpa',
        'status',
        'breakdown_json',
        'last_computed_at',
        'published_at'
    ];

    // Các trường cần định dạng lại
    protected $casts = [
        'breakdown_json' => 'array',  // Cast breakdown_json thành mảng
        'last_computed_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    // Mối quan hệ với bảng `user`
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Mối quan hệ với bảng `assessment_periods`
    public function period()
    {
        return $this->belongsTo(AssessmentPeriod::class, 'assessment_period_id');
    }
}
