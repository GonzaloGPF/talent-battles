<?php

namespace Tests\Feature\Commands;

use App\Enums\Roles;
use App\Mail\ClaimProfileEmail;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SendClaimLinksTest extends TestCase
{
    use RefreshDatabase;

    private const REPLY_TO = 'hello@talentbattles.test';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Sleep::fake();
        Notification::fake();
        config(['mail.contact_email' => self::REPLY_TO]);
    }

    #[Test]
    public function each_producer_gets_a_link_that_opens_their_claim_page()
    {
        $producer = $this->producer();

        $this->artisan('app:send-claim-links', ['users' => [$producer->id]])->assertSuccessful();

        Mail::assertSent(ClaimProfileEmail::class, fn (ClaimProfileEmail $mail) => $mail->hasTo($producer->email)
            && $mail->hasReplyTo(self::REPLY_TO));
        $this->get(Mail::sent(ClaimProfileEmail::class)->first()->url)->assertOk();
        $this->assertNotNull($producer->fresh()->claim_link_sent_at);
    }

    #[Test]
    public function a_producer_only_gets_the_email_again_when_asked()
    {
        $producer = $this->producer();

        $this->artisan('app:send-claim-links', ['users' => [$producer->id]])->assertSuccessful();
        $this->artisan('app:send-claim-links', ['users' => [$producer->id]])->assertSuccessful();

        Mail::assertSentCount(1);

        $this->artisan('app:send-claim-links', ['users' => [$producer->id], '--resend' => true])->assertSuccessful();

        Mail::assertSentCount(2);
    }

    #[Test]
    public function a_dry_run_sends_nothing_and_creates_no_link()
    {
        $producer = $this->producer();

        $this->artisan('app:send-claim-links', ['users' => [$producer->id], '--dry-run' => true])->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertNull($producer->fresh()->claim_token);
        $this->assertNull($producer->fresh()->claim_link_sent_at);
    }

    #[Test]
    public function staff_accounts_are_never_emailed()
    {
        $admin = User::factory()->admin()->create();

        $this->artisan('app:send-claim-links', ['users' => [$admin->id]])->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertNull($admin->fresh()->claim_token);
    }

    #[Test]
    public function nothing_is_sent_without_an_inbox_for_the_replies()
    {
        config(['mail.contact_email' => null]);
        $producer = $this->producer();

        $this->artisan('app:send-claim-links', ['users' => [$producer->id]])->assertFailed();

        Mail::assertNothingSent();
    }

    #[Test]
    public function the_email_is_in_the_language_of_each_profile_unless_one_is_given()
    {
        $spanish = $this->producer(['locale' => 'es']);
        $english = $this->producer(['locale' => 'en']);

        $this->artisan('app:send-claim-links', ['users' => [$spanish->id, $english->id]])->assertSuccessful();

        Mail::assertSent(ClaimProfileEmail::class, fn (ClaimProfileEmail $mail) => $mail->hasTo($spanish->email) && $mail->locale === 'es');
        Mail::assertSent(ClaimProfileEmail::class, fn (ClaimProfileEmail $mail) => $mail->hasTo($english->email) && $mail->locale === 'en');

        $this->artisan('app:send-claim-links', ['users' => [$english->id], '--locale' => 'es', '--resend' => true])->assertSuccessful();

        Mail::assertSent(ClaimProfileEmail::class, fn (ClaimProfileEmail $mail) => $mail->hasTo($english->email) && $mail->locale === 'es');
    }

    #[Test]
    public function emails_are_spaced_out()
    {
        $producers = [$this->producer()->id, $this->producer()->id, $this->producer()->id];

        $this->artisan('app:send-claim-links', ['users' => $producers, '--pause' => 7])->assertSuccessful();

        Mail::assertSentCount(3);
        Sleep::assertSequence([Sleep::for(7)->seconds(), Sleep::for(7)->seconds()]);
    }

    #[Test]
    public function a_link_that_could_not_be_sent_stops_working()
    {
        $producer = $this->producer();
        Mail::shouldReceive('to')->andThrow(new Exception('The mail server is down'));

        $this->artisan('app:send-claim-links', ['users' => [$producer->id]])->assertFailed();

        $this->assertNull($producer->fresh()->claim_token);
        $this->assertNull($producer->fresh()->claim_link_sent_at);
    }

    #[Test]
    public function the_email_says_where_to_decide_and_until_when()
    {
        $mail = new ClaimProfileEmail('Seed Beats', 'https://talentbattles.test/users/1/claim?key=abc', '30 de diciembre de 2026', 'https://talentbattles.test/docs/es/privacy');
        $mail->locale('es');

        $mail->assertHasSubject('Tu perfil en Talent Battles');
        $mail->assertSeeInHtml('https://talentbattles.test/users/1/claim?key=abc');
        $mail->assertSeeInText('caduca el 30 de diciembre de 2026');
        $mail->assertSeeInHtml('https://talentbattles.test/docs/es/privacy');
    }

    private function producer(array $attributes = []): User
    {
        return create(User::class, ['role' => Roles::USER, ...$attributes]);
    }
}
