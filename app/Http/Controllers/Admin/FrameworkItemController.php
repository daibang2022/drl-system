<?php

// app/Http/Controllers/Admin/FrameworkItemController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FrameworkItemRequest;
use App\Models\{CriteriaFramework, CriteriaFrameworkItem};

class FrameworkItemController extends Controller
{
    public function __construct() { $this->middleware(['auth','can:is-doan-truong']); }

    public function store(FrameworkItemRequest $req, CriteriaFramework $framework)
    {
        CriteriaFrameworkItem::create($req->validated() + ['framework_id'=>$framework->id]);
        return back()->with('ok','Đã thêm tiêu chí vào khung');
    }

    public function update(FrameworkItemRequest $req, CriteriaFramework $framework, CriteriaFrameworkItem $item)
    {
        abort_if($item->framework_id !== $framework->id, 404);
        $item->update($req->validated());
        return back()->with('ok','Đã cập nhật');
    }

    public function destroy(CriteriaFramework $framework, CriteriaFrameworkItem $item)
    {
        abort_if($item->framework_id !== $framework->id, 404);
        $item->delete();
        return back()->with('ok','Đã gỡ tiêu chí');
    }
}
