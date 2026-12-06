<?php

namespace App\Filament\Infolists\Components\Concerns;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

trait ExportsTimelineToExcel
{
    public function downloadExcel()
    {
        $data = $this->getViewData();
        $spreadsheet = $this->makeTimelineSpreadsheet($data);
        $filename = 'chronologie-' . Str::slug($data['timelineHeading']) . '.xlsx';

        return response()->streamDownload(
            static function () use ($spreadsheet): void {
                (new Xlsx($spreadsheet))->save('php://output');
            },
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    private function makeTimelineSpreadsheet(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Chronologie');
        $sheet->setShowGridlines(false);

        $columns = $this->getExcelTimelineColumns($data);
        $lastColumn = $this->excelColumnName($columns + 1);
        $sheet->mergeCells("B1:{$lastColumn}1");
        $sheet->setCellValue('A1', 'Chronologie');
        $sheet->setCellValue('B1', $data['timelineHeading']);
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$lastColumn}1")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE5E7EB');
        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getRowDimension(1)->setRowHeight(22);
        $sheet->freezePane('B3');

        $this->writeExcelTimelineHeader($sheet, $data, $columns, $lastColumn);

        $currentRow = 3;

        foreach ($data['timelineRows'] as $timelineRow) {
            $sheet->setCellValue("A{$currentRow}", $timelineRow['label']);
            $sheet->mergeCells("B{$currentRow}:{$lastColumn}{$currentRow}");
            $sheet->getStyle("A{$currentRow}:{$lastColumn}{$currentRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$currentRow}:{$lastColumn}{$currentRow}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFF3F4F6');
            $sheet->getRowDimension($currentRow)->setRowHeight(18);
            $currentRow++;

            foreach ($timelineRow['events'] as $event) {
                $eventStart = $this->getExcelEventRange($event, $columns, $data);
                $eventEnd = $eventStart['end'];
                $eventStartColumn = $eventStart['start'];
                $eventText = implode(' — ', array_filter([
                    $event['label'],
                    $event['description'],
                ], fn (string $text): bool => trim($text) !== ''));
                $this->fillExcelRange(
                    $sheet,
                    $currentRow,
                    $eventStartColumn,
                    $eventEnd,
                    $data['timelineColors'][$event['color']],
                    $eventText,
                );
                $sheet->getRowDimension($currentRow)->setRowHeight(16);
                $currentRow++;

                $subeventsByLane = [];

                foreach ($event['subevents'] as $subevent) {
                    $subeventsByLane[$subevent['lane']][] = $subevent;
                }

                foreach ($subeventsByLane as $subevents) {
                    foreach ($subevents as $subevent) {
                        $range = $this->getExcelSubeventRange($subevent, $columns, $data);
                        $this->fillExcelRange(
                            $sheet,
                            $currentRow,
                            $range['start'],
                            $range['end'],
                            $subevent['color'],
                            $subevent['type'],
                        );
                    }

                    $sheet->getRowDimension($currentRow)->setRowHeight(9);
                    $currentRow++;
                }

                foreach ($event['comments'] as $comment) {
                    if ($comment['text'] === '') {
                        continue;
                    }

                    $this->fillExcelRange(
                        $sheet,
                        $currentRow,
                        $eventStartColumn,
                        $eventEnd,
                        $comment['color'],
                        trim($comment['label'] . ': ' . $comment['text']),
                    );
                    $sheet->getRowDimension($currentRow)->setRowHeight(8);
                    $currentRow++;
                }
            }
        }

        for ($column = 2; $column <= $columns + 1; $column++) {
            $sheet->getColumnDimension($this->excelColumnName($column))->setWidth(
                $data['timelineDisplayMode'] === 'week-by-day' || $data['timelinePeriod'] === 'day'
                    ? 1.5
                    : ($data['timelinePeriod'] === 'year' ? 1 : 3.5),
            );
        }

        return $spreadsheet;
    }

    private function getExcelTimelineColumns(array $data): int
    {
        if ($data['timelineDisplayMode'] === 'week-by-day' || $data['timelinePeriod'] === 'day') {
            return 288;
        }

        return match ($data['timelinePeriod']) {
            'week' => 7,
            'month' => $data['timelinePeriodStart']->daysInMonth,
            'year' => $data['timelinePeriodStart']->daysInYear,
        };
    }

    private function writeExcelTimelineHeader(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        array $data,
        int $columns,
        string $lastColumn,
    ): void {
        $sheet->setCellValue('A2', 'Groupe');

        if ($data['timelineDisplayMode'] === 'week-by-day' || $data['timelinePeriod'] === 'day') {
            $slotsPerLabel = $data['timelineDisplayMode'] === 'week-by-day' ? 12 : 24;

            for ($slot = 0; $slot < $columns; $slot += $slotsPerLabel) {
                $startColumnIndex = $slot + 2;
                $endColumnIndex = min($slot + $slotsPerLabel + 1, $columns + 1);
                $startColumn = $this->excelColumnName($startColumnIndex);
                $endColumn = $this->excelColumnName($endColumnIndex);
                $sheet->mergeCells("{$startColumn}2:{$endColumn}2");
                $sheet->setCellValue("{$startColumn}2", sprintf('%02d:00', (int) ($slot / 12)));
                $sheet->getStyle("{$startColumn}2:{$endColumn}2")->getAlignment()->setHorizontal('center');
            }
        } elseif ($data['timelinePeriod'] === 'year') {
            $offset = 0;

            foreach ($data['timelineTicks'] as $index => $tick) {
                $monthStart = $data['timelinePeriodStart']->copy()->addMonths($index);
                $monthColumns = $monthStart->daysInMonth;
                $startColumn = $this->excelColumnName($offset + 2);
                $endColumn = $this->excelColumnName($offset + $monthColumns + 1);
                $sheet->mergeCells("{$startColumn}2:{$endColumn}2");
                $sheet->setCellValue("{$startColumn}2", $tick['label']);
                $sheet->getStyle("{$startColumn}2:{$endColumn}2")->getAlignment()->setHorizontal('center');
                $offset += $monthColumns;
            }
        } elseif ($data['timelinePeriod'] === 'week') {
            for ($index = 0; $index < 7; $index++) {
                $date = $data['timelinePeriodStart']->copy()->addDays($index);
                $column = $this->excelColumnName($index + 2);
                $sheet->setCellValue($column . '2', $date->locale(app()->getLocale())->translatedFormat('D d/m'));
            }
        } else {
            for ($day = 1; $day <= $columns; $day++) {
                $column = $this->excelColumnName($day + 1);
                $sheet->setCellValue("{$column}2", $day);
            }
        }

        $sheet->getStyle("A2:{$lastColumn}2")->getFont()->setBold(true);
        $sheet->getStyle("A2:{$lastColumn}2")->getAlignment()->setVertical('center');
        $sheet->getRowDimension(2)->setRowHeight(20);
    }

    /**
     * @return array{start: int, end: int}
     */
    private function getExcelEventRange(array $event, int $columns, array $data): array
    {
        if ($data['timelineDisplayMode'] === 'week-by-day' || $data['timelinePeriod'] === 'day') {
            $startSeconds = ($event['start']->hour * 3600) + ($event['start']->minute * 60) + $event['start']->second;
            $endSeconds = $event['end']->format('H:i:s') === '00:00:00' && $event['end']->gt($event['start'])
                ? 86400
                : ($event['end']->hour * 3600) + ($event['end']->minute * 60) + $event['end']->second;

            return $this->excelCellRange($startSeconds / 86400, $endSeconds / 86400, $columns);
        }

        $periodSeconds = $data['timelinePeriodStart']->diffInSeconds($data['timelinePeriodEnd']);
        $startSeconds = $data['timelinePeriodStart']->diffInSeconds($event['start']);
        $endSeconds = $data['timelinePeriodStart']->diffInSeconds($event['end']);

        return $this->excelCellRange($startSeconds / $periodSeconds, $endSeconds / $periodSeconds, $columns);
    }

    /**
     * @return array{start: int, end: int}
     */
    private function getExcelSubeventRange(array $subevent, int $columns, array $data): array
    {
        if ($data['timelineDisplayMode'] === 'week-by-day' || $data['timelinePeriod'] === 'day') {
            $startSeconds = ($subevent['start']->hour * 3600) + ($subevent['start']->minute * 60) + $subevent['start']->second;
            $endSeconds = $subevent['end']->format('H:i:s') === '00:00:00' && $subevent['end']->gt($subevent['start'])
                ? 86400
                : ($subevent['end']->hour * 3600) + ($subevent['end']->minute * 60) + $subevent['end']->second;

            return $this->excelCellRange($startSeconds / 86400, $endSeconds / 86400, $columns);
        }

        $periodSeconds = $data['timelinePeriodStart']->diffInSeconds($data['timelinePeriodEnd']);
        $startSeconds = $data['timelinePeriodStart']->diffInSeconds($subevent['start']);
        $endSeconds = $data['timelinePeriodStart']->diffInSeconds($subevent['end']);

        return $this->excelCellRange($startSeconds / $periodSeconds, $endSeconds / $periodSeconds, $columns);
    }

    /**
     * @return array{start: int, end: int}
     */
    private function excelCellRange(float $startRatio, float $endRatio, int $columns): array
    {
        $start = min($columns - 1, max(0, (int) floor($startRatio * $columns)));
        $end = min($columns - 1, max($start, (int) ceil($endRatio * $columns) - 1));

        return ['start' => $start + 2, 'end' => $end + 2];
    }

    private function fillExcelRange(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        int $row,
        int $startColumn,
        int $endColumn,
        string $color,
        string $text = '',
    ): void {
        $startAddress = $this->excelColumnName($startColumn) . $row;
        $sheet->getStyle($startAddress . ':' . $this->excelColumnName($endColumn) . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF' . strtoupper(ltrim($color, '#')));
        $sheet->getStyle($startAddress)->getAlignment()
            ->setHorizontal('left')
            ->setVertical('center');

        if ($text !== '') {
            $sheet->setCellValue($startAddress, $text);
        }
    }

    private function excelColumnName(int $column): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column);
    }
}
