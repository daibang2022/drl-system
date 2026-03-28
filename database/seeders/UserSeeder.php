<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin (Đoàn trường)
        User::updateOrCreate(
            ['username'=>'admin'],
            [
                'password'=>'Admin@123',
                'full_name'=>'Admin User',
                'role'=>'admin',
                'position_type_id'=>1,
                'status'=>'active',
            ]
        );

        // Cán bộ Liên chi khoa CNTT
        User::updateOrCreate(
            ['username'=>'lc_cntt'],
            [
                'password'=>'Lc@123456',
                'full_name'=>'Liên chi CNTT',
                'role'=>'user',
                'position_type_id'=>2,
                'department_id'=>1,
                'status'=>'active',
            ]
        );

        // Bí thư Chi đoàn CNTT-K23-01
        User::updateOrCreate(
            ['username'=>'cd_k23_01'],
            [
                'password'=>'Cd@123456',
                'full_name'=>'Bí thư CNTT-K23-01',
                'role'=>'user',
                'position_type_id'=>3,
                'department_id'=>1,
                'branch_id'=>1,
                'status'=>'active',
            ]
        );

        // Đoàn viên mẫu
        User::updateOrCreate(
            ['username'=>'sv01'],
            [
                'password' => bcrypt('Sv@123456'),
                'full_name' => 'Nguyễn Anh',
                'student_code' => '2312001',
                'role' => 'user',
                'position_type_id' => 4,  // Đoàn viên
                'department_id' => 1,  // Khoa CNTT
                'branch_id' => 1,  // Chi đoàn CNTT-K23-01
                'class_code' => 'D23 CNTT1',
                'branch_name' => 'CNTT-K23-01',
                'status' => 'active',
            ]
        );
    }
}
