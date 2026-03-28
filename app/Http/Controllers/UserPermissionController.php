<?php

// app/Http/Controllers/UserPermissionController.php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\PositionType;
use Illuminate\Http\Request;

class UserPermissionController extends Controller
{
    // Hiển thị form phân quyền
    public function edit(User $user)
    {
        $positionTypes = PositionType::all();

        return view('users.assign-position-type', [
            'user'           => $user,
            'positionTypes'  => $positionTypes,
        ]);
    }

    // Lưu phân quyền
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'position_type_id' => ['required', 'exists:position_types,id'],
        ]);

        $user->update([
            'position_type_id' => $data['position_type_id'],
        ]);

        return redirect()->back()->with('success', 'Phân quyền thành công!');
    }
}
