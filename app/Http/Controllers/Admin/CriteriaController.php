<?php

// app/Http/Controllers/Admin/CriteriaController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CriteriaRequest;
use App\Models\Criteria;
use Illuminate\Http\Request;

class CriteriaController extends Controller
{
    public function __construct() { $this->middleware(['auth','can:is-doan-truong']); }

    public function index(Request $r)
    {
        $q = Criteria::query();
        if ($s = $r->get('s')) $q->where(fn($x)=>$x->where('code','like',"%$s%")->orWhere('name','like',"%$s%"));
        $list = $q->orderBy('sort_order')->orderBy('code')->paginate(20)->withQueryString();
        return view('admin.criteria.index', compact('list'));
    }

    public function create() { return view('admin.criteria.form', ['criteria'=>new Criteria()]); }

    public function store(CriteriaRequest $req)
    {
        Criteria::create($req->validated());
        return redirect()->route('admin.criteria.index')->with('ok','Đã tạo tiêu chí');
    }

    public function edit(Criteria $criteria) { return view('admin.criteria.form', compact('criteria')); }

    public function update(CriteriaRequest $req, Criteria $criteria)
    {
        $criteria->update($req->validated());
        return redirect()->route('admin.criteria.index')->with('ok','Đã cập nhật');
    }

    public function destroy(Criteria $criteria)
    {
        $criteria->delete();
        return back()->with('ok','Đã xoá');
    }
}
