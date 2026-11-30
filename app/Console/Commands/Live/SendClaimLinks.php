<?php

namespace App\Console\Commands\Live;

use App\Enums\Roles;
use App\Facades\Logger;
use App\Mail\ClaimProfileEmail;
use App\Models\User;
use App\Services\ProfileClaimService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;

class SendClaimLinks extends Command
{
    use ConfirmableTrait;

    public const LOCALES = ['es', 'en'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-claim-links
                            {users* : Ids of the profiles whose producers get their link}
                            {--dry-run : List who would get an email, without sending anything}
                            {--locale= : Language of the emails (es or en), instead of the one of each profile}
                            {--pause=5 : Seconds to wait between emails}
                            {--resend : Also email the profiles that already got their link}
                            {--force : Force the operation to run when in production}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Email the producers of profiles made by the platform the link to keep them or delete them';

    /**
     * Only the profiles given are emailed, since nothing tells which ones the platform made. Each producer gets one
     * email with a new link, which replaces the one the profile had. Staff accounts are never handed over, and a
     * profile that already got its link is skipped unless it is asked for again.
     */
    public function handle(ProfileClaimService $profileClaimService): int
    {
        $locale = $this->option('locale');

        if ($locale !== null && ! in_array($locale, self::LOCALES, true)) {
            $this->error('The locale has to be one of: '.implode(', ', self::LOCALES));

            return self::FAILURE;
        }

        if (! config('mail.contact_email')) {
            $this->error('Set APP_CONTACT_EMAIL first: producers reply to the email there.');

            return self::FAILURE;
        }

        $ids = array_map('intval', (array) $this->argument('users'));
        $users = User::whereKey($ids)->orderBy('id')->get();
        $missing = array_diff($ids, $users->modelKeys());

        $this->table(['Id', 'Name', 'Email', 'Language', 'Email sent'], $users->map(fn (User $user) => [
            $user->id,
            $user->getNickName(),
            $user->email,
            $this->localeFor($user),
            $this->skipReason($user) ?? 'Yes',
        ]));

        if ($missing) {
            $this->warn('Not found: '.implode(', ', $missing));
        }

        $recipients = $users->reject(fn (User $user) => $this->skipReason($user) !== null)->values();

        if ($this->option('dry-run') || $recipients->isEmpty() || ! $this->confirmToProceed()) {
            return self::SUCCESS;
        }

        $sent = 0;

        foreach ($recipients as $index => $user) {
            if ($index > 0) {
                Sleep::for(intval($this->option('pause')))->seconds();
            }

            $sent += (int) $this->send($user, $profileClaimService);
        }

        $this->info("Sent $sent of {$recipients->count()} emails.");

        return $sent === $recipients->count() ? self::SUCCESS : self::FAILURE;
    }

    private function skipReason(User $user): ?string
    {
        return match (true) {
            $user->role !== Roles::USER => 'No, staff account',
            ! filter_var($user->email, FILTER_VALIDATE_EMAIL) => 'No, invalid email',
            $user->claim_link_sent_at && ! $this->option('resend') => "No, already sent on {$user->claim_link_sent_at->toDateString()}",
            default => null,
        };
    }

    private function localeFor(User $user): string
    {
        $locale = $this->option('locale');

        if (is_string($locale)) {
            return $locale;
        }

        return in_array($user->locale, self::LOCALES, true) ? $user->locale : config()->string('app.locale');
    }

    /**
     * A link that could not be sent is revoked, so no working link exists that nobody received.
     */
    private function send(User $user, ProfileClaimService $profileClaimService): bool
    {
        $locale = $this->localeFor($user);
        $link = $profileClaimService->createLink($user);

        try {
            Mail::to($user->email)->locale($locale)->send(new ClaimProfileEmail(
                $user->getNickName(),
                $link['url'],
                Carbon::parse($link['expires_at'])->settings(['locale' => $locale])->isoFormat('LL'),
                url("docs/$locale/privacy"),
            ));
        } catch (Exception $exception) {
            $profileClaimService->revokeLink($user);
            Logger::exception($exception, ['user' => $user->id]);
            $this->error("User $user->id: {$exception->getMessage()}");

            return false;
        }

        $user->forceFill(['claim_link_sent_at' => now()])->saveQuietly();
        $this->line("Sent to user $user->id");

        return true;
    }
}
