<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Send idempotent in-app reminders for current confirmed appointments';

    public function handle(): int
    {
        $now = now();
        $sent = 0;

        Appointment::query()
            ->where('status', 'confirmed')
            ->whereNull('session_outcome')
            ->whereNotNull('student_id')
            ->whereNotNull('counselor_id')
            ->whereBetween('appointment_date', [
                $now->copy()->subMinutes(3),
                $now->copy()->addMinutes(33),
            ])
            ->orderBy('id')
            ->chunkById(100, function ($appointments) use ($now, &$sent): void {
                foreach ($appointments as $appointment) {
                    if (!$appointment->appointment_date) {
                        continue;
                    }

                    foreach ([30, 5, 0] as $minutesBefore) {
                        $dueAt = $appointment->appointment_date->copy()->subMinutes($minutesBefore);
                        if ($now->greaterThanOrEqualTo($dueAt)
                            && $now->lessThan($dueAt->copy()->addMinutes(3))) {
                            $sent += NotificationService::appointmentReminder($appointment, $minutesBefore);
                        }
                    }
                }
            });

        $this->info("Created {$sent} appointment reminder notifications.");

        return self::SUCCESS;
    }
}
