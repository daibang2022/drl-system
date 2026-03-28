<?php

// database/migrations/xxxx_xx_xx_xxxxxx_rename_users_to_user_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class RenameUsersToUserTable extends Migration
{
    public function up(): void
    {
        Schema::rename('users', 'user');  // Đổi tên bảng từ 'users' thành 'user'
    }

    public function down(): void
    {
        Schema::rename('user', 'users');  // Quay lại tên cũ nếu rollback
    }
}
