<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PositionType extends Model
{
    protected $table = 'position_types';

    // Mapping TRÙNG với bảng bạn gửi:
    // id = 1 Đoàn viên
    // id = 2 Cán bộ chi đoàn
    // id = 3 Liên chi
    // id = 4 Cán bộ Đoàn trường
    public const DOAN_VIEN   = 1;
    public const CHI_DOAN    = 2;
    public const LIEN_CHI    = 3;
    public const DOAN_TRUONG = 4;

    public static function label(int $id): string
    {
        return match ($id) {
            self::DOAN_VIEN   => 'Đoàn viên',
            self::CHI_DOAN    => 'Cán bộ chi đoàn',
            self::LIEN_CHI    => 'Liên chi',
            self::DOAN_TRUONG => 'Cán bộ Đoàn trường',
            default           => 'Không xác định',
        };
    }
}
