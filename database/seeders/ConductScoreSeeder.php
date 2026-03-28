<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ConductScoreSeeder extends Seeder
{
    public function run(): void
    {
        $uid = DB::table('user')->where('username','sv01')->value('id');

        $rows = [
            [
                'user_id'      => $uid,
                'points'       => 3,
                'activity'     => 'Tham gia tình nguyện',
                'category'     => 'participation',
                'note'         => null,
                'submitted_by' => $uid,
                'status'       => 'approved',
                'approved_by'  => 1,
                'submitted_at' => now()->subDays(10),
                'approved_at'  => now()->subDays(9),
            ],
            [
                'user_id'      => $uid,
                'points'       => 4,
                'activity'     => 'Hỗ trợ sự kiện khoa',
                'category'     => 'leadership',
                'note'         => null,
                'submitted_by' => $uid,
                'status'       => 'approved',
                'approved_by'  => 1,
                'submitted_at' => now()->subDays(8),
                'approved_at'  => now()->subDays(7),
            ],
        ];

        $cols   = Schema::getColumnListing('conduct_scores');
        $colSet = array_flip($cols);

        foreach ($rows as $r) {
            // Nếu bảng không có 'activity' nhưng có 'description' => map
            if (!in_array('activity', $cols) && in_array('description', $cols) && isset($r['activity'])) {
                $r['description'] = $r['activity'];
                unset($r['activity']);
            }

            // Bỏ các cột không tồn tại
            foreach (['category','note','submitted_by','approved_by','submitted_at','approved_at'] as $c) {
                if (!in_array($c, $cols)) unset($r[$c]);
            }

            // Giữ lại đúng các cột thật sự có
            $r = array_intersect_key($r, $colSet);

            DB::table('conduct_scores')->insert($r);
        }
    }
}
