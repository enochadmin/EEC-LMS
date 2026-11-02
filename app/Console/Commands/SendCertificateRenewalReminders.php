<?php

namespace App\Console\Commands;

use App\Services\WorkflowReminderService;
use Illuminate\Console\Command;

class SendCertificateRenewalReminders extends Command
{
    protected $signature = 'lms:send-certificate-renewal-reminders';

    protected $description = 'Send certificate expiry reminders and escalate expired credentials.';

    public function handle(WorkflowReminderService $reminders): int
    {
        $sent = $reminders->sendCertificateRenewalReminders();
        $this->info("Sent {$sent} certificate renewal reminder(s) or escalation(s).");

        return self::SUCCESS;
    }
}
