<?php

use App\Models\StudentSelfAssessment;
use Illuminate\Support\Facades\Storage;

// 1. Check Schema
echo "Checking Schema...\n";
$cols = \Illuminate\Support\Facades\Schema::getColumnListing('student_self_assessments');
if (in_array('evidence_file_name', $cols)) {
    echo "Column 'evidence_file_name' EXISTS.\n";
} else {
    echo "Column 'evidence_file_name' MISSING!\n";
}

// 2. Check Fillable
echo "Checking Model Fillable...\n";
$model = new StudentSelfAssessment();
$fillable = $model->getFillable();
if (in_array('evidence_file_name', $fillable)) {
    echo "Field 'evidence_file_name' is FILLABLE.\n";
} else {
    echo "Field 'evidence_file_name' is NOT FILLABLE.\n";
}

// 3. Test Save
echo "Testing Save...\n";
$item = StudentSelfAssessment::latest()->whereNotNull('evidence_file')->first();
if ($item) {
    echo "Found item ID: " . $item->id . "\n";
    echo "Current Name: " . ($item->evidence_file_name ?? 'NULL') . "\n";

    $item->evidence_file_name = 'debug_test.pdf';
    $saved = $item->save();

    echo "Save Result: " . ($saved ? 'TRUE' : 'FALSE') . "\n";
    echo "Fresh Name: " . $item->fresh()->evidence_file_name . "\n";
} else {
    echo "No item with evidence found.\n";
}
