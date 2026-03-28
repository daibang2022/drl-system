<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class EvidenceSubmission extends Model {
  protected $fillable = [
    'assessment_id','user_id','assessment_period_id','criteria_id',
    'file_url','file_name','file_type','file_size','checksum',
    'description','is_primary','status','reviewed_by','reviewed_at','reviewer_note','submitted_at'
  ];
}