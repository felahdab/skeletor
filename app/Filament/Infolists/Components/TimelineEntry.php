<?php

namespace App\Filament\Infolists\Components;

use Closure;
use Filament\Infolists\Components\ViewEntry;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class TimelineEntry extends ViewEntry
{
    protected string $view = 'filament.infolists.components.timeline-entry';

    protected int | Closure | null $year = null;

    private const COLORS = [
        'blue' => '#0ea5e9',
        'cyan' => '#06b6d4',
        'green' => '#22c55e',
        'olive' => '#849500',
        'pink' => '#e879d3',
        'purple' => '#7e22ce',
        'red' => '#ef4444',
        'amber' => '#f59e0b',
        'gray' => '#6b7280',
    ];

    public function year(int | Closure $year): static
    {
        $this->year = $year;

        return $this;
    }

    public function getViewData(): array
    {
        $rows = $this->getState() ?? [];

        if (! is_array($rows)) {
            throw new InvalidArgumentException('Timeline state must be an array of rows.');
        }

        $year = $this->evaluate($this->year) ?? $this->inferYear($rows);

        if (! is_int($year) || $year < 1 || $year > 9999) {
            throw new InvalidArgumentException('Timeline year must be an integer between 1 and 9999.');
        }

        $yearStart = Carbon::create($year, 1, 1)->startOfDay();
        $yearEnd = $yearStart->copy()->endOfYear();
        $daysInYear = $yearStart->diffInDays($yearEnd->copy()->addDay());

        return [
            ...parent::getViewData(),
            'timelineYear' => $year,
            'timelineMonths' => $this->getMonths($yearStart, $daysInYear),
            'timelineQuarters' => $this->getQuarters($yearStart, $daysInYear),
            'timelineRows' => $this->prepareRows($rows, $yearStart, $yearEnd, $daysInYear),
            'timelineColors' => self::COLORS,
        ];
    }

    private function inferYear(array $rows): int
    {
        foreach ($rows as $row) {
            if (! is_array($row) || ! is_string($row['label'] ?? null) || ! is_array($row['events'] ?? null)) {
                throw new InvalidArgumentException('Each timeline row must have a string label and an events array.');
            }

            foreach ($row['events'] as $event) {
                if (! is_array($event)) {
                    throw new InvalidArgumentException('Each timeline event must be an array.');
                }

                $date = $event['start'] ?? $event['date'] ?? null;

                if ($date !== null) {
                    return Carbon::parse($date)->year;
                }
            }
        }

        return now()->year;
    }

    private function getMonths(Carbon $yearStart, int $daysInYear): array
    {
        $months = [];

        for ($month = 1; $month <= 12; $month++) {
            $date = $yearStart->copy()->month($month);
            $offset = $yearStart->diffInDays($date);
            $days = $date->daysInMonth;

            $months[] = [
                'label' => $date->locale(app()->getLocale())->translatedFormat('M'),
                'left' => ($offset / $daysInYear) * 100,
                'width' => ($days / $daysInYear) * 100,
            ];
        }

        return $months;
    }

    private function getQuarters(Carbon $yearStart, int $daysInYear): array
    {
        $quarters = [];

        for ($quarter = 1; $quarter <= 4; $quarter++) {
            $startMonth = (($quarter - 1) * 3) + 1;
            $start = $yearStart->copy()->month($startMonth);
            $end = $start->copy()->addMonths(3)->subDay();

            $quarters[] = [
                'label' => "T{$quarter}",
                'left' => ($yearStart->diffInDays($start) / $daysInYear) * 100,
                'width' => (($start->diffInDays($end) + 1) / $daysInYear) * 100,
            ];
        }

        return $quarters;
    }

    private function prepareRows(array $rows, Carbon $yearStart, Carbon $yearEnd, int $daysInYear): array
    {
        $preparedRows = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! is_string($row['label'] ?? null) || ! is_array($row['events'] ?? null)) {
                throw new InvalidArgumentException('Each timeline row must have a string label and an events array.');
            }

            $events = [];

            foreach ($row['events'] as $event) {
                if (! is_array($event)) {
                    throw new InvalidArgumentException('Each timeline event must be an array.');
                }

                $eventStart = Carbon::parse($event['start'] ?? $event['date'] ?? throw new InvalidArgumentException('Each timeline event must have a start or date.'))->startOfDay();
                $eventEnd = Carbon::parse($event['end'] ?? $event['start'] ?? $event['date'] ?? $eventStart)->startOfDay();

                if ($eventEnd->lt($eventStart)) {
                    throw new InvalidArgumentException('A timeline event cannot end before it starts.');
                }

                if ($eventStart->gt($yearEnd) || $eventEnd->lt($yearStart)) {
                    continue;
                }

                $type = $event['type'] ?? 'bar';

                if (! in_array($type, ['bar', 'milestone', 'note'], true)) {
                    throw new InvalidArgumentException("Unsupported timeline event type [{$type}].");
                }

                $visibleStart = $eventStart->copy()->max($yearStart);
                $visibleEnd = $eventEnd->copy()->min($yearEnd);
                $lane = $event['lane'] ?? null;
                $color = $event['color'] ?? 'blue';
                $label = $event['label'] ?? '';
                $description = $event['description'] ?? '';

                if ($lane !== null && (! is_int($lane) || $lane < 0)) {
                    throw new InvalidArgumentException('Timeline event lanes must be non-negative integers.');
                }

                if (! is_string($color) || ! array_key_exists($color, self::COLORS)) {
                    throw new InvalidArgumentException('Timeline event color is not supported.');
                }

                if (! is_string($label) || ! is_string($description)) {
                    throw new InvalidArgumentException('Timeline event labels and descriptions must be strings.');
                }

                $events[] = [
                    'start' => $visibleStart,
                    'end' => $visibleEnd,
                    'startLabel' => $visibleStart->format('d/m'),
                    'endLabel' => $visibleEnd->format('d/m'),
                    'label' => $label,
                    'description' => $description,
                    'type' => $type,
                    'color' => $color,
                    'lane' => $lane,
                    'sortDate' => $visibleStart->getTimestamp(),
                ];
            }

            usort($events, fn (array $a, array $b): int => $a['sortDate'] <=> $b['sortDate']);

            $laneEnds = [];

            foreach ($events as &$event) {
                if ($event['lane'] === null) {
                    $event['lane'] = 0;

                    while (isset($laneEnds[$event['lane']]) && $laneEnds[$event['lane']] >= $event['start']->getTimestamp()) {
                        $event['lane']++;
                    }
                }

                $laneEnds[$event['lane']] = $event['end']->getTimestamp();
                $event['left'] = ($yearStart->diffInDays($event['start']) / $daysInYear) * 100;
                $event['width'] = (($event['start']->diffInDays($event['end']) + 1) / $daysInYear) * 100;
                unset($event['sortDate']);
            }
            unset($event);

            $preparedRows[] = [
                'label' => $row['label'],
                'events' => $events,
                'height' => (empty($laneEnds) ? 1 : (max(array_keys($laneEnds)) + 1)) * 56,
            ];
        }

        return $preparedRows;
    }
}
