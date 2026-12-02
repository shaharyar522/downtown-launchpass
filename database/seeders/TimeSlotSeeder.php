<?php

namespace Database\Seeders;

use App\Models\TimeSlot;
use Illuminate\Database\Seeder;

class TimeSlotSeeder extends Seeder
{
    /** Default schedule: hourly slots from 12 PM to 9 PM. */
    public function run(): void
    {
        if (TimeSlot::exists()) {
            return; // never overwrite slots the admin has already configured
        }

        foreach (range(12, 20) as $i => $hour) {
            $start = sprintf('%02d:00', $hour);
            $end = sprintf('%02d:00', $hour + 1);

            TimeSlot::create([
                'label' => TimeSlot::makeLabel($start, $end),
                'start_time' => $start,
                'end_time' => $end,
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);
        }
    }
}
