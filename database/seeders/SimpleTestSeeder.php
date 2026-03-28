<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\{Criteria, CriteriaFramework, FrameworkSection, FrameworkSectionItem};

class SimpleTestSeeder extends Seeder
{
    public function run(): void
    {
        // Simple test - just create 1 section with 1 sub-section and 1 criteria
        $fw = CriteriaFramework::first();

        if (!$fw) {
            echo "No framework found. Please create one first.\n";
            return;
        }

        echo "Using framework: {$fw->name}\n";

        // Create level 1 section
        $section1 = FrameworkSection::create([
            'framework_id' => $fw->id,
            'code' => 'TEST1.',
            'title' => 'Test Section 1',
            'max_points' => 40,
            'level' => 1,
            'parent_id' => null,
            'sort_order' => 99,
        ]);

        echo "Created section: {$section1->title}\n";

        // Create level 2 sub-section
        $sub11 = FrameworkSection::create([
            'framework_id' => $fw->id,
            'parent_id' => $section1->id,
            'code' => 'TEST1.1.',
            'title' => 'Test Sub-section 1.1',
            'max_points' => 30,
            'level' => 2,
            'sort_order' => 1,
        ]);

        echo "Created sub-section: {$sub11->title}\n";

        // Create criteria
        $criteria = Criteria::firstOrCreate(
            ['code' => 'TESTCT1'],
            ['name' => 'Test Criteria 1', 'requires_proof' => false, 'status' => 'active']
        );

        echo "Created/found criteria: {$criteria->code}\n";

        // Add criteria to sub-section
        FrameworkSectionItem::create([
            'section_id' => $sub11->id,
            'criteria_id' => $criteria->id,
            'max_points' => 10,
            'sort_order' => 0,
        ]);

        echo "Added criteria to sub-section\n";
        echo "SUCCESS!\n";
    }
}
