<?php
// repro_score.php

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

// Mock class to simulate StudentSelfAssessment
class MockAssessment extends Model
{
    protected $guarded = [];
}

// simulate items
$item1 = new MockAssessment(['id' => 1, 'self_score' => 6]);
$item2 = new MockAssessment(['id' => 2, 'self_score' => 6]);

$assessments = collect([$item1, $item2]);

echo "Initial Sum: " . $assessments->sum('self_score') . "\n";

$self = $assessments->first();
$self->self_score = $assessments->sum('self_score');

echo "Updated self->self_score: " . $self->self_score . "\n";
echo "Post-Update Sum: " . $assessments->sum('self_score') . "\n";

if ($assessments->sum('self_score') == 18) {
    echo "BUG CONFIRMED: Modifying the first item corrupted the collection sum.\n";
} else {
    echo "Logic seems fine (Sum is " . $assessments->sum('self_score') . ")\n";
}
