<?php

namespace App\Shared\Logging;

use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;
use Monolog\LogRecord;

/**
 * Tap Monolog untuk semua channel berkas: menyembunyikan nilai rahasia di
 * context/extra dan menyamarkan alamat email di pesan (BSSN kategori f,
 * UU PDP). Dipasang lewat 'tap' di config/logging.php.
 */
final class RedactSensitiveData
{
    public const REDACTED = '[disembunyikan]';

    private const SENSITIVE_KEY = '/pass(word)?|token|secret|api[_-]?key|credential|remember|recovery|authori[sz]ation|cookie|otp|two_factor|^code$|session/i';

    private const EMAIL = '/\b([A-Za-z0-9._%+-]{1,2})[A-Za-z0-9._%+-]*@([A-Za-z0-9.-]+\.[A-Za-z]{2,})\b/';

    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if ($monolog instanceof Monolog) {
            $monolog->pushProcessor(fn (LogRecord $record): LogRecord => $this->process($record));
        }
    }

    public function process(LogRecord $record): LogRecord
    {
        return $record->with(
            message: self::maskEmails($record->message),
            context: $this->redact($record->context),
            extra: $this->redact($record->extra),
        );
    }

    public static function maskEmails(string $value): string
    {
        return (string) preg_replace(self::EMAIL, '$1***@$2', $value);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEY, $key) === 1) {
                $values[$key] = self::REDACTED;

                continue;
            }

            if (is_array($value)) {
                $values[$key] = $this->redact($value);
            } elseif (is_string($value)) {
                $values[$key] = self::maskEmails($value);
            }
        }

        return $values;
    }
}
