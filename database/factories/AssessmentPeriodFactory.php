<?php
// database/factories/AssessmentPeriodFactory.php

namespace Database\Factories;

use App\Models\AssessmentPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssessmentPeriodFactory extends Factory
{
    protected $model = AssessmentPeriod::class;

    public function definition()
    {
        return [
            'name'          => 'Học kỳ '.$this->faker->randomElement([1,2]).' - 2024-2025',
            'semester'      => $this->faker->randomElement(['1','2']),
            'academic_year' => '2024-2025',
            'framework_id'  => null,
            'department_id' => null,
            'start_date'    => '2024-09-01 00:00:00',
            'end_date'      => '2025-01-15 23:59:59',
            'status'        => 'not_started',
            'confirm_required' => true,
            'confirm_start' => '2025-01-16 00:00:00',
            'confirm_end'   => '2025-01-30 23:59:59',
        ];
    }
}
