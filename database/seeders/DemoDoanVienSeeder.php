<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\PositionType;

class DemoDoanVienSeeder extends Seeder
{
    public function run(): void
    {
        // chỉnh lại nếu bạn muốn khoa / chi đoàn khác
        $branchId     = 1;   // chi đoàn
        $departmentId = 1;   // khoa (nếu null thì để null)

        for ($i = 1; $i <= 10; $i++) {
            $num = str_pad($i, 2, '0', STR_PAD_LEFT);

            User::create([
                'username'         => 'dv' . $num,
                'student_code'     => 'DV2025' . $num,
                'email'            => 'dv' . $num . '@demo.test',
                'full_name'        => 'Đoàn viên ' . $num,
                'role'             => 'user',
                'position_id'      => null,
                // hoặc để 1 nếu bạn không dùng constant
                'position_type_id' => PositionType::DOAN_VIEN,
                'department_id'    => $departmentId,
                'branch_id'        => $branchId,
                'password'         => Hash::make('123456'), // mật khẩu mặc định
                'status'           => 'active',
            ]);
        }
    }
}
