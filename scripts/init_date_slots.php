<?php
require_once __DIR__ . '/../app/common.php';

function generateDateSlots() {
    execute("DELETE FROM general_yuyue_date_slot WHERE date < DATE_SUB(CURDATE(), INTERVAL 3 DAY)");
    
    $timeSlots = fetchAll("SELECT id, p_val AS start_time, t_val AS end_time, number, status FROM general_yuyue_time WHERE status = 1 ORDER BY p_val ASC");
    
    if (empty($timeSlots)) {
        echo "No time slots found in general_yuyue_time\n";
        return;
    }
    
    for ($i = 0; $i < 3; $i++) {
        $date = date('Y-m-d', strtotime("+{$i} day"));
        
        $existingCount = fetchColumn("SELECT COUNT(*) FROM general_yuyue_date_slot WHERE date = ?", [$date]);
        
        if ($existingCount == 0) {
            foreach ($timeSlots as $slot) {
                execute(
                    "INSERT INTO general_yuyue_date_slot (date, time_id, start_time, end_time, number, remaining, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [$date, $slot['id'], $slot['start_time'], $slot['end_time'], $slot['number'], $slot['number'], $slot['status']]
                );
            }
            echo "Generated slots for {$date}: " . count($timeSlots) . " records\n";
        } else {
            echo "Slots already exist for {$date}: {$existingCount} records\n";
        }
    }
}

generateDateSlots();
echo "\nDate slots generation completed.\n";
