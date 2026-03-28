<?php

// tests/Feature/PeriodActivationTest.php
namespace Tests\Feature;

use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\DepartmentPeriodActivation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodActivationTest extends TestCase
{
    use RefreshDatabase;

    protected function makeDoanTruong(): User {
        return User::factory()->create(['position_type_id'=>1]);
    }
    protected function makeLienChi(int $deptId): User {
        return User::factory()->create(['position_type_id'=>2, 'department_id'=>$deptId]);
    }

    public function test_admin_can_create_and_open_period(): void
    {
        $admin = $this->makeDoanTruong();
        $this->actingAs($admin);

        $res = $this->post('/periods', [
          'name'=>'HK1 2024-2025', 'semester'=>'HK1', 'academic_year'=>'2024-2025',
          'start_date'=>'2024-10-01','end_date'=>'2024-12-31','status'=>'draft','confirm_required'=>0
        ]);
        $res->assertRedirect();

        $p = AssessmentPeriod::first();
        $this->post(route('periods.open',$p))->assertRedirect();
        $this->assertEquals('open', $p->fresh()->status);
    }

    public function test_lien_chi_can_activate_their_department(): void
    {
        $dept = Department::factory()->create();
        $p = AssessmentPeriod::factory()->create([
          'status'=>'open','start_date'=>'2024-10-01','end_date'=>'2024-12-31'
        ]);
        $user = $this->makeLienChi($dept->id);
        $this->actingAs($user);

        $this->post(route('periods.activation.activate', [$p->id, $dept->id]), [
          'is_active'=>1,'local_start_date'=>'2024-10-10','local_end_date'=>'2024-12-20'
        ])->assertRedirect();

        $act = DepartmentPeriodActivation::where([
          'assessment_period_id'=>$p->id,'department_id'=>$dept->id
        ])->first();

        $this->assertTrue($act->is_active);
    }
}
