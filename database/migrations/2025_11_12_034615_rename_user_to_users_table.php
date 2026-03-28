<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class RenameUserToUsersTable extends Migration
{
    public function up()
    {
        Schema::rename('user', 'users');  // Đổi tên bảng từ 'user' thành 'users'
    }

    public function down()
    {
        Schema::rename('users', 'user');  // Quay lại tên cũ nếu rollback
    }
}
