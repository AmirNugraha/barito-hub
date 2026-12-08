<?php

namespace App\Shared\Support;

/**
 * Membuang kunci yang berpotensi berisi rahasia dari metadata kejadian,
 * termasuk di dalam array bersarang.
 */
final class MetadataSanitizer
{
    private const SENSITIVE_PATTERN = '/pass(word)?|token|secret|api[_-]?key|credential|remember|recovery/i';

    /**
     * @param  array<array-key, mixed>  $metadata
     * @return array<array-key, mixed>
     */
    public function sanitize(array $metadata): array
    {
        $clean = [];

        foreach ($metadata as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_PATTERN, $key) === 1) {
                continue;
            }

            $clean[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }

        return $clean;
    }
}
