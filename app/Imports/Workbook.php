<?php

namespace App\Imports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Writes and reads the .xlsx files of the import page (docs/15-pre-launch.md, part 11.2, D-265):
 * row 1 has the Arabic headings, row 2 (hidden) the database names the upload reads, and the data
 * starts on row 3. The kind of sheet is kept in a property of the file.
 */
final class Workbook
{
    public const KEY_ROW = 2;

    public const DATA_ROW = 3;

    /** Data rows a file may have; 100 products (D-267) with their variants fit. */
    public const MAX_ROWS = 1000;

    public const PROPERTY = 'talabat_sheet';

    public const LISTS = 'lists';

    public static function make(Sheet $sheet): Spreadsheet
    {
        $book = new Spreadsheet;
        $book->getProperties()->setTitle($sheet->title())->setCustomProperty(self::PROPERTY, $sheet->type());

        $ws = $book->getActiveSheet();
        $ws->setTitle(mb_substr($sheet->title(), 0, 31));
        $ws->setRightToLeft(true);

        $columns = $sheet->columns();
        $last = Coordinate::stringFromColumnIndex(count($columns));
        $end = self::DATA_ROW + self::MAX_ROWS - 1;
        // Text cells, so a SKU like 00123 or a price keeps what was typed.
        $ws->getStyle('A'.self::DATA_ROW.':'.$last.$end)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        $i = 1;
        foreach ($columns as $key => $label) {
            $col = Coordinate::stringFromColumnIndex($i++);
            $ws->setCellValue($col.'1', $label);
            $ws->setCellValue($col.self::KEY_ROW, $key);
            $ws->getColumnDimension($col)->setAutoSize(true);
        }
        $ws->getStyle('A1:'.$last.'1')->getFont()->setBold(true);
        $ws->getRowDimension(self::KEY_ROW)->setVisible(false);
        $ws->freezePane('A'.self::DATA_ROW);

        $row = self::DATA_ROW;
        foreach ($sheet->current() as $values) {
            $i = 1;
            foreach (array_keys($columns) as $key) {
                $ws->setCellValueExplicit(Coordinate::stringFromColumnIndex($i++).$row, (string) ($values[$key] ?? ''), DataType::TYPE_STRING);
            }
            $row++;
        }

        self::dropdowns($book, $ws, $sheet, array_keys($columns), $end);
        $book->setActiveSheetIndex(0);

        return $book;
    }

    public static function download(Sheet $sheet): StreamedResponse
    {
        $book = self::make($sheet);
        $name = 'talabat-'.$sheet->type().'-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * @return array<int, array<string, string>> Excel row number => key => trimmed text; empty rows left out.
     *
     * @throws BadSheet
     */
    public static function read(string $path, Sheet $sheet): array
    {
        try {
            $reader = IOFactory::createReader('Xlsx');
            if (! $reader->canRead($path)) {
                throw new BadSheet(__('import.bad.file'));
            }
            $reader->setReadDataOnly(true);
            $book = $reader->load($path);
        } catch (BadSheet $e) {
            throw $e;
        } catch (Throwable) {
            throw new BadSheet(__('import.bad.file'));
        }

        try {
            if ($book->getProperties()->getCustomPropertyValue(self::PROPERTY) !== $sheet->type()) {
                throw new BadSheet(__('import.bad.type', ['name' => $sheet->title()]));
            }
            $ws = $book->getSheet(0);

            $keys = [];
            $width = Coordinate::columnIndexFromString($ws->getHighestDataColumn());
            for ($i = 1; $i <= $width; $i++) {
                $key = self::text($ws, $i, self::KEY_ROW);
                if ($key !== '') {
                    $keys[$i] = $key;
                }
            }
            $expected = $sheet->keys();
            $found = array_values($keys);
            sort($expected);
            sort($found);
            if ($found !== $expected) {
                throw new BadSheet(__('import.bad.columns', ['name' => $sheet->title()]));
            }

            $highest = $ws->getHighestDataRow();
            if ($highest - self::DATA_ROW + 1 > self::MAX_ROWS) {
                throw new BadSheet(__('import.bad.rows', ['max' => self::MAX_ROWS]));
            }

            $rows = [];
            for ($r = self::DATA_ROW; $r <= $highest; $r++) {
                $values = [];
                foreach ($keys as $i => $key) {
                    $values[$key] = self::text($ws, $i, $r);
                }
                if (implode('', $values) !== '') {
                    $rows[$r] = $values;
                }
            }
            if (! $rows) {
                throw new BadSheet(__('import.bad.empty'));
            }

            return $rows;
        } finally {
            $book->disconnectWorksheets();
        }
    }

    /** A cell as trimmed text; a number typed in a number cell loses its float noise. */
    private static function text(Worksheet $ws, int $col, int $row): string
    {
        $value = $ws->getCell(Coordinate::stringFromColumnIndex($col).$row)->getCalculatedValue();
        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }
        if (is_float($value)) {
            $value = rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
        } elseif (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        return trim((string) $value);
    }

    /** A hidden "lists" sheet holds each dropdown's values; the column reads its list from there. */
    private static function dropdowns(Spreadsheet $book, Worksheet $ws, Sheet $sheet, array $keys, int $end): void
    {
        $lists = $sheet->lists();
        if (! $lists) {
            return;
        }
        $hidden = $book->createSheet();
        $hidden->setTitle(self::LISTS);
        $hidden->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $n = 1;
        foreach ($lists as $key => $values) {
            $listCol = Coordinate::stringFromColumnIndex($n++);
            $hidden->setCellValue($listCol.'1', $key);
            foreach (array_values($values) as $i => $value) {
                $hidden->setCellValueExplicit($listCol.($i + 2), $value, DataType::TYPE_STRING);
            }
            $col = Coordinate::stringFromColumnIndex(array_search($key, $keys, true) + 1);

            $rule = new DataValidation;
            $rule->setType(DataValidation::TYPE_LIST)
                ->setErrorStyle(DataValidation::STYLE_STOP)
                ->setAllowBlank(true)
                ->setShowDropDown(true)
                ->setShowErrorMessage(true)
                ->setError(__('import.pick'))
                ->setFormula1(self::LISTS.'!$'.$listCol.'$2:$'.$listCol.'$'.max(2, count($values) + 1));
            $ws->setDataValidation($col.self::DATA_ROW.':'.$col.$end, $rule);
        }
    }
}
