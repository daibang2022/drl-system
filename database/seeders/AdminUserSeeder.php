<?php

// database/seeders/AdminUserSeeder.php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\PositionType;
use App\Models\Department;
use App\Models\Branch;

class AdminUserSeeder extends Seeder
{
   public function run(): void
{
    $admin = \App\Models\User::updateOrCreate(
      ['username' => 'admin'],
      [
        'password' => 'Admin@123',
        'full_name' => 'System Admin',
        'role' => 'admin',
        'position_type_id' => PositionType::DOAN_TRUONG, // level 1
        'department_id' => null,
        'branch_id' => null,
        'status' => 'active',
      ]
    );
}
}
