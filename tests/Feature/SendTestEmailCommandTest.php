<?php

namespace Tests\Feature;

use App\Mail\TestEmailMail;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendTestEmailCommandTest extends TestCase
{
    public function test_it_sends_a_test_email_to_the_fixed_recipient(): void
    {
        Mail::fake();

        $this->assertSame(0, Artisan::call('app:send-test-email'));

        Mail::assertSent(TestEmailMail::class, function (TestEmailMail $mail): bool {
            return $mail->hasTo('jhamir.villasan@gmail.com');
        });
    }
}
