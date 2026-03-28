<?php

// app/Http/Controllers/Admin/CriteriaFrameworkController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FrameworkRequest;
use App\Models\{CriteriaFramework, Criteria, CriteriaFrameworkItem};
use Illuminate\Http\Request;

class CriteriaFrameworkController extends Controller
{
    public function __construct() { $this->middleware(['auth','can:is-doan-truong']); }

    public function index()
    {
        $list = CriteriaFramework::latest()->paginate(20);
        return view('admin.frameworks.index', compact('list'));
    }

    public function create()  { return view('admin.frameworks.form', ['fw'=>new CriteriaFramework()]); }
    public function store(FrameworkRequest $req)
    {
        $fw = CriteriaFramework::create($req->validated());
        return redirect()->route('admin.frameworks.edit',$fw)->with('ok','Đã tạo khung');
    }

    public function edit(CriteriaFramework $framework)
    {
        $items = $framework->items; // đã with('criteria') trong model
        $allCriteria = Criteria::orderBy('sort_order')->orderBy('code')->get();
        return view('admin.frameworks.form', ['fw'=>$framework,'items'=>$items,'allCriteria'=>$allCriteria]);
    }

    public function update(FrameworkRequest $req, CriteriaFramework $framework)
    {
        $framework->update($req->validated());
        return back()->with('ok','Đã lưu khung');
    }

    public function destroy(CriteriaFramework $framework)
    {
        $framework->delete();
        return back()->with('ok','Đã xoá khung');
    }
}
