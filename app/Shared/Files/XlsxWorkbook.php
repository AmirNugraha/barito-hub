<?php

namespace App\Shared\Files;

use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menulis beberapa lembar tabel ke satu berkas XLSX dengan OpenSpout v4 dan
 * mengembalikan isinya. Berkas sementara langsung dihapus. Dipakai laporan
 * bulanan (Hub) dan ekspor register/laporan modul.
 */
final class XlsxWorkbook
{
    private const INVALID_SHEET_CHARS = ['\\', '/', '?', '*', ':', '[', ']'];

    /**
     * @param  list<array{name: string, headings: list<string>, rows: list<list<string|int|float>>}>  $sheets
     */
    public function write(array $sheets): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'hub-'.Str::uuid7().'.xlsx';

        try {
            $writer = new Writer;
            $writer->openToFile($path);
            $bold = (new Style)->setFontBold();

            foreach ($sheets as $index => $sheet) {
                $current = $index === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
                $current->setName($this->sheetName($sheet['name'], $index));

                if ($sheet['headings'] !== []) {
                    $writer->addRow(Row::fromValues($sheet['headings'], $bold));
                }

                foreach ($sheet['rows'] as $row) {
                    $writer->addRow(Row::fromValues($row));
                }
            }

            $writer->close();

            return (string) file_get_contents($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function sheetName(string $name, int $index): string
    {
        $name = trim(mb_substr(str_replace(self::INVALID_SHEET_CHARS, ' ', $name), 0, 31));

        return $name === '' ? 'Lembar '.($index + 1) : $name;
    }
}
