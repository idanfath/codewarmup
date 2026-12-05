<?php

namespace App\Console\Commands;

use App\Enums\NotificationTargetType;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * The console twin of the admin "Kirim notifikasi" page. With --title it runs
 * without prompts (scripts, cron); without it, it asks for each field.
 */
#[Signature('notification:send
    {--title= : Title; giving it skips the prompts}
    {--body= : Message text (required)}
    {--to=users : users (every user account), admins, everyone, or comma-separated emails}
    {--url= : Button link, starting with / or https://}
    {--label=Buka : Button label}
    {--mail : Also send it by email}')]
#[Description('Send a notification to users, admins, everyone, or some accounts by email.')]
class SendNotificationCommand extends Command
{
    public function handle(NotificationService $notifications): int
    {
        $interactive = blank($this->option('title'));

        $title = $interactive ? text(label: 'Judul', required: true) : (string) $this->option('title');
        $body = $interactive ? text(label: 'Isi pesan', required: true) : trim((string) $this->option('body'));

        if ($body === '') {
            $this->error('A message body is required (--body).');

            return self::FAILURE;
        }

        $to = $interactive
            ? select(label: 'Kirim ke', options: ['users' => 'Semua pengguna', 'admins' => 'Semua admin', 'everyone' => 'Semua akun', 'emails' => 'Email tertentu'], default: 'users')
            : (string) $this->option('to');

        if ($to === 'emails') {
            $to = text(label: 'Email penerima (pisahkan dengan koma)', required: true);
        }

        $url = $interactive ? text(label: 'Link tombol (opsional)', placeholder: '/dashboard atau https://…') : (string) $this->option('url');

        if ($url !== '' && ! preg_match('#^(/|https://)#', $url)) {
            $this->error('The link must start with / (a page in the app) or https://.');

            return self::FAILURE;
        }

        $label = $url === '' ? null : ($interactive ? text(label: 'Label tombol', default: 'Buka') : (string) $this->option('label'));
        $mail = $interactive ? confirm(label: 'Kirim lewat email juga?', default: false) : (bool) $this->option('mail');

        [$targetType, $role, $recipientIds] = match ($to) {
            'users' => [NotificationTargetType::Role, UserRole::User->value, null],
            'admins' => [NotificationTargetType::Role, UserRole::Admin->value, null],
            'everyone' => [NotificationTargetType::Everyone, null, null],
            default => [NotificationTargetType::Users, null, $this->recipientIds($to)],
        };

        if ($recipientIds === []) {
            return self::FAILURE;
        }

        $notifications->send(
            title: $title,
            targetType: $targetType,
            createdBy: null,
            body: $body,
            recipientIds: $recipientIds,
            role: $role,
            action_url: $url !== '' ? $url : null,
            action_label: $label,
            sendEmail: $mail,
        );

        $this->info('Notification sent.');

        return self::SUCCESS;
    }

    /**
     * Account ids for the given emails, or an empty list (with the error
     * printed) when one of them has no account.
     *
     * @return list<int>
     */
    private function recipientIds(string $emails): array
    {
        $emails = array_values(array_unique(array_filter(array_map(fn (string $email): string => mb_strtolower(trim($email)), preg_split('/[\s,;]+/', $emails) ?: []))));
        $ids = User::query()->whereIn('email', $emails)->pluck('id', 'email');
        $missing = array_diff($emails, $ids->keys()->all());

        if ($emails === [] || $missing !== []) {
            $this->error($emails === [] ? 'No emails given.' : 'No account for: '.implode(', ', $missing));

            return [];
        }

        return $ids->values()->all();
    }
}
