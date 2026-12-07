<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

class MailConfigureCommand extends Command
{
    protected $signature = 'mail:configure
                            {--dry-run : Show the new configuration without writing .env}';

    protected $description = 'Configure SMTP settings in .env and clear the configuration cache';

    public function handle(): int
    {
        $envPath = base_path('.env');

        if (! is_file($envPath)) {
            $this->error('.env not found. Copy .env.example to .env first.');

            return self::FAILURE;
        }

        $currentMailer = (string) config('mail.default', 'log');
        $currentHost = (string) config('mail.mailers.smtp.host', '');
        $currentPort = (string) config('mail.mailers.smtp.port', '');
        $currentUser = (string) config('mail.mailers.smtp.username', '');
        $currentPassword = (string) config('mail.mailers.smtp.password', '');
        $currentFrom = (string) config('mail.from.address', '');
        $currentFromName = (string) config('mail.from.name', '');
        $currentEhlo = (string) config('mail.mailers.smtp.local_domain', '');

        $this->info('Current mail configuration');
        $this->table(
            ['Setting', 'Value'],
            [
                ['Mailer', $currentMailer],
                ['SMTP host', $currentHost !== '' ? $currentHost : '-'],
                ['SMTP port', $currentPort !== '' ? $currentPort : '-'],
                ['SMTP username', $currentUser !== '' ? $currentUser : '-'],
                ['SMTP password', $currentPassword !== '' ? '<set>' : '<empty>'],
                ['From address', $currentFrom !== '' ? $currentFrom : '-'],
                ['From name', $currentFromName !== '' ? $currentFromName : '-'],
                ['EHLO domain', $currentEhlo !== '' ? $currentEhlo : '-'],
            ]
        );

        $mailerChoices = ['smtp', 'log'];
        $mailerDefault = $currentMailer === 'smtp' ? 0 : 1;
        $mailer = (string) $this->choice('Mail driver', $mailerChoices, $mailerDefault);

        $values = ['MAIL_MAILER' => $mailer];

        if ($mailer === 'smtp') {
            $host = (string) $this->ask(
                'SMTP host',
                $currentHost !== '' ? $currentHost : 'smtp.gmail.com'
            );
            $port = (string) $this->ask(
                'SMTP port (587 for STARTTLS, 465 for TLS)',
                $currentPort !== '' ? $currentPort : '587'
            );

            $schemeChoices = [
                'null  (STARTTLS, usually port 587)',
                'smtps (implicit TLS, usually port 465)',
                'smtp  (no encryption, local/testing only)',
            ];
            $schemeLabel = (string) $this->choice('Encryption scheme', $schemeChoices, 0);
            $scheme = str_starts_with($schemeLabel, 'smtps')
                ? 'smtps'
                : (str_starts_with($schemeLabel, 'smtp') ? 'smtp' : 'null');

            $username = (string) $this->ask('SMTP username', $currentUser);
            $password = $this->secret('SMTP password / app password (leave blank to keep current)');
            $fromDefault = $currentFrom;

            if ($fromDefault === '' || $fromDefault === 'no-reply@example.com') {
                $fromDefault = $username !== '' ? $username : 'no-reply@example.com';
            }

            $fromAddress = (string) $this->ask('From address', $fromDefault);
            $fromName = (string) $this->ask(
                'From name',
                $currentFromName !== '' ? $currentFromName : (string) config('app.name', 'J-ZAKAT')
            );
            $ehloDomain = (string) $this->ask(
                'EHLO domain',
                $currentEhlo !== '' ? $currentEhlo : (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost')
            );

            $values += [
                'MAIL_SCHEME' => $scheme,
                'MAIL_HOST' => $host,
                'MAIL_PORT' => $port,
                'MAIL_USERNAME' => $username,
                'MAIL_FROM_ADDRESS' => $fromAddress,
                'MAIL_FROM_NAME' => $fromName,
                'MAIL_EHLO_DOMAIN' => $ehloDomain,
            ];

            if (is_string($password) && $password !== '') {
                $values['MAIL_PASSWORD'] = $password;
            }

            if (! isset($values['MAIL_PASSWORD']) && $currentPassword === '') {
                $this->warn('SMTP password is still empty. Set it before running mail:test.');
            }
        }

        $this->newLine();
        $this->info('New mail configuration');
        $this->table(
            ['Key', 'Value'],
            collect($values)
                ->map(fn (string $value, string $key): array => [
                    $key,
                    $key === 'MAIL_PASSWORD' ? '<set>' : $value,
                ])
                ->values()
                ->all()
        );

        if ($this->option('dry-run')) {
            $this->info('Dry run only. .env was not modified.');

            return self::SUCCESS;
        }

        try {
            foreach ($values as $key => $value) {
                $this->writeEnvValue($envPath, $key, $value);
            }
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        Artisan::call('config:clear');
        $this->info('SMTP configuration saved to .env and config cache cleared.');
        $this->line('Next: php artisan mail:test your-email@example.com');

        return self::SUCCESS;
    }

    private function writeEnvValue(string $path, string $key, string $value): void
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("Unable to read {$path}.");
        }

        $line = $key.'='.$this->formatEnvValue($value);
        $pattern = '/^'.preg_quote($key, '/').'=[^\r\n]*/m';

        if (preg_match($pattern, $contents) === 1) {
            $contents = (string) preg_replace($pattern, $line, $contents, 1);
        } else {
            $contents = rtrim($contents).PHP_EOL.$line.PHP_EOL;
        }

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException("Unable to write {$path}.");
        }
    }

    private function formatEnvValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s#="\'\\\\$]/', $value) === 1) {
            return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
        }

        return $value;
    }
}
