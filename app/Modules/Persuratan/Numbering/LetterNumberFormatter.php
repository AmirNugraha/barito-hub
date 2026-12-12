<?php

namespace App\Modules\Persuratan\Numbering;

use InvalidArgumentException;

/**
 * Mengisi pola nomor surat, misalnya {jenis}.{urut}/{klasifikasi}/{unit}/{bulan_romawi}/{tahun}
 * menjadi S.12/KEU.01.03/TU/XII/2026. Murni tanpa database.
 *
 * Placeholder: {urut}, {urut:N} (diisi nol di depan sampai N digit), {jenis},
 * {klasifikasi}, {unit}, {bulan}, {bulan_romawi}, {tahun}.
 */
final class LetterNumberFormatter
{
    public const PLACEHOLDERS = ['urut', 'jenis', 'klasifikasi', 'unit', 'bulan', 'bulan_romawi', 'tahun'];

    /** {jenis} wajib karena urutan nomor terpisah per jenis naskah (ADR 0005). */
    public const REQUIRED = ['urut', 'jenis', 'tahun'];

    public const MAX_PADDING = 6;

    private const ROMAN_MONTHS = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    private const TOKEN = '/\{([a-z_]+)(?::(\d+))?\}/';

    public function format(string $pattern, NumberParts $parts): string
    {
        $errors = $this->errors($pattern);

        if ($errors !== []) {
            throw new InvalidArgumentException($errors[0]);
        }

        return (string) preg_replace_callback(self::TOKEN, function (array $match) use ($parts): string {
            return match ($match[1]) {
                'urut' => str_pad((string) $parts->sequence, (int) ($match[2] ?? 0), '0', STR_PAD_LEFT),
                'jenis' => $parts->documentTypeCode,
                'klasifikasi' => $parts->classificationCode,
                'unit' => $parts->unitCode,
                'bulan' => $parts->letterDate->format('m'),
                'bulan_romawi' => self::ROMAN_MONTHS[$parts->letterDate->month],
                'tahun' => $parts->letterDate->format('Y'),
                default => throw new InvalidArgumentException($match[0]),
            };
        }, $pattern);
    }

    /**
     * Pesan galat pola; kosong bila pola sah.
     *
     * @return list<string>
     */
    public function errors(string $pattern): array
    {
        $errors = [];
        preg_match_all(self::TOKEN, $pattern, $matches, PREG_SET_ORDER);
        $found = [];

        foreach ($matches as $match) {
            $name = $match[1];

            if (! in_array($name, self::PLACEHOLDERS, true)) {
                $errors[] = __('persuratan.pattern.unknown', ['placeholder' => $match[0]]);

                continue;
            }

            if (isset($match[2]) && ($name !== 'urut' || (int) $match[2] < 1 || (int) $match[2] > self::MAX_PADDING)) {
                $errors[] = __('persuratan.pattern.padding', ['placeholder' => $match[0], 'max' => self::MAX_PADDING]);
            }

            $found[] = $name;
        }

        foreach (self::REQUIRED as $required) {
            if (! in_array($required, $found, true)) {
                $errors[] = __('persuratan.pattern.required', ['placeholder' => '{'.$required.'}']);
            }
        }

        // Kurung kurawal di luar placeholder yang dikenali.
        if (str_contains((string) preg_replace(self::TOKEN, '', $pattern), '{') || str_contains((string) preg_replace(self::TOKEN, '', $pattern), '}')) {
            $errors[] = __('persuratan.pattern.braces');
        }

        return array_values(array_unique($errors));
    }
}
