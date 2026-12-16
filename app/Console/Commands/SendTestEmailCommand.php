<?php

namespace App\Console\Commands;

use App\Mail\TestEmailMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendTestEmailCommand extends Command
{
    protected $signature = 'app:send-test-email';

    protected $description = 'Send a test email to the configured test recipient';

    public function handle(): int
    {
        Mail::to('jhamir.villasan@gmail.com')->send(new TestEmailMail());

        $this->info('Test email sent to jhamir.villasan@gmail.com.');

        return self::SUCCESS;
    }
}
