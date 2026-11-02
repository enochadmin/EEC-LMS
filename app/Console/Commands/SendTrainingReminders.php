<?php

namespace App\Console\Commands;

use App\Services\WorkflowReminderService;
use Illuminate\Console\Command;

class SendTrainingReminders extends Command
{
    protected $signature = 'lms:send-training-reminders';

    protected $description = 'Send learner due-date reminders and escalate overdue training.';

    public function handle(WorkflowReminderService $reminders): int
    {
        $sent = $reminders->sendTrainingReminders();
        $this->info("Sent {$sent} training reminder(s) or escalation(s).");

        return self::SUCCESS;
    }
}
