<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A table from App\Reports\Tables as an .xlsx download (D-285, docs/16-reports.md, part 3): a right-to-left
 * sheet with the title in row 1, the headings in row 3, then the rows and the totals. Amounts are numbers
 * with 3 decimals, so Excel can add them up.
 */
final class Workbook
{
    public const HEAD_ROW = 3;

    public static function make(array $table): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('report');
        $sheet->setCellValueExplicit('A1', $table['title'], DataType::TYPE_STRING);
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $r = self::HEAD_ROW;
        foreach (array_values($table['headings']) as $i => $heading) {
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1).$r, $heading, DataType::TYPE_STRING);
        }
        $sheet->getStyle('A'.$r.':'.Coordinate::stringFromColumnIndex(max(1, count($table['headings']))).$r)->getFont()->setBold(true);

        foreach ($table['rows'] as $cells) {
            self::row($sheet, ++$r, $cells);
        }
        if ($table['foot']) {
            self::row($sheet, ++$r, $table['foot']);
            $sheet->getStyle('A'.$r.':'.Coordinate::stringFromColumnIndex(count($table['foot'])).$r)->getFont()->setBold(true);
        }
        foreach (range(1, max(1, count($table['headings']))) as $i) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        return $book;
    }

    public static function download(array $table, string $name): StreamedResponse
    {
        $book = self::make($table);

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $name.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private static function row($sheet, int $r, array $cells): void
    {
        foreach (array_values($cells) as $i => $cell) {
            $at = Coordinate::stringFromColumnIndex($i + 1).$r;
            if ($cell['v'] === null || $cell['v'] === '') {
                continue;
            }
            match ($cell['t']) {
                'money' => $sheet->setCellValueExplicit($at, $cell['v'], DataType::TYPE_NUMERIC)->getStyle($at)->getNumberFormat()->setFormatCode('#,##0.000'),
                'pct' => $sheet->setCellValueExplicit($at, (float) $cell['v'] / 100, DataType::TYPE_NUMERIC)->getStyle($at)->getNumberFormat()->setFormatCode('0.0%'),
                'num' => $sheet->setCellValueExplicit($at, (int) $cell['v'], DataType::TYPE_NUMERIC),
                default => $sheet->setCellValueExplicit($at, (string) $cell['v'], DataType::TYPE_STRING),
            };
        }
    }
}
