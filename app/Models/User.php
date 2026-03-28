<?php
// app/Models/User.php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'user';

    protected $fillable = [
        'username',
        'password',
        'student_code',
        'email',
        'full_name',
        'role',
        'position_id',
        'position_type_id',
        'position_name',
        'department_id',
        'branch_id',
        'status',
    ];

    protected $hidden = ['password', 'remember_token'];

    // ================== Mutators ==================
    // Tự hash bằng bcrypt nếu giá trị chưa phải hash ($2y$...)
    public function setPasswordAttribute($value): void
    {
        $this->attributes['password'] = Str::startsWith((string) $value, '$2y$')
            ? $value
            : bcrypt($value);
    }

    // ================== Relations ==================
    public function positionType()
    {
        return $this->belongsTo(PositionType::class, 'position_type_id');
    }
    public function department()
    {
        return $this->belongsTo(Department::class);
    }
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    // ================== Helpers ==================
    // Nếu bạn đã định nghĩa hằng số trong PositionType (DOAN_TRUONG/LIEN_CHI/CHI_DOAN/DOAN_VIEN)
    public function level(): ?int
    {
        return $this->positionType?->level;
    }

    public function isDoanTruong(): bool
    {
        return (int) $this->position_type_id === PositionType::DOAN_TRUONG;
    }
    public function isLienChi(): bool
    {
        return (int) $this->position_type_id === PositionType::LIEN_CHI;
    }
    public function isChiDoan(): bool
    {
        return (int) $this->position_type_id === PositionType::CHI_DOAN;
    }
    public function isDoanVien(): bool
    {
        return (int) $this->position_type_id === PositionType::DOAN_VIEN;
    }

    // Scope
    public function scopeSameDepartment($q, ?int $deptId)
    {
        return $q->where('department_id', $deptId);
    }
    public function scopeSameBranch($q, ?int $branchId)
    {
        return $q->where('branch_id', $branchId);
    }
}
