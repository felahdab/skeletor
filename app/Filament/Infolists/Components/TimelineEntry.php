<?php

namespace App\Filament\Infolists\Components;

use Closure;
use DateTimeInterface;
use Filament\Infolists\Components\ViewEntry;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class TimelineEntry extends ViewEntry
{
    protected string $view = 'filament.infolists.components.timeline-entry';

    protected string | Closure $period = 'year';

    protected string | int | DateTimeInterface | Closure | null $periodDate = null;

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
        return $this->period('year', $year);
    }

    public function period(
        string | Closure $period,
        string | int | DateTimeInterface | Closure | null $date = null,
    ): static {
        $this->period = $period;
        $this->periodDate = $date;

        return $this;
    }

    public function getViewData(): array
    {
        $rows = $this->getState() ?? [];

        if (! is_array($rows)) {
            throw new InvalidArgumentException('Timeline state must be an array of rows.');
        }

        $period = $this->evaluate($this->period);

        if (! is_string($period) || ! in_array($period, ['day', 'week', 'month', 'year'], true)) {
            throw new InvalidArgumentException('Timeline period must be day, week, month, or year.');
        }

        $date = $this->evaluate($this->periodDate) ?? $this->inferDate($rows);

        if ($period === 'year' && is_int($date)) {
            $date = Carbon::create($date, 1, 1);
        } elseif (! $date instanceof DateTimeInterface && ! is_string($date)) {
            throw new InvalidArgumentException('Timeline period date must be a date or a year.');
        }

        $anchor = Carbon::parse($date);
        [$periodStart, $periodEnd] = $this->getPeriodBounds($period, $anchor);
        $periodSeconds = $periodStart->diffInSeconds($periodEnd);

        return [
            ...parent::getViewData(),
            'timelinePeriod' => $period,
            'timelineHeading' => $this->getPeriodHeading($period, $anchor),
            'timelineQuarters' => $period === 'year' ? $this->getQuarters($periodStart, $periodSeconds) : [],
            'timelineTicks' => $this->getTicks($period, $periodStart, $periodEnd, $periodSeconds),
            'timelineRows' => $this->prepareRows($rows, $periodStart, $periodEnd, $periodSeconds, $period),
            'timelineColors' => self::COLORS,
        ];
    }

    private function inferDate(array $rows): DateTimeInterface | string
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

                if ($date !== null && (is_string($date) || $date instanceof DateTimeInterface)) {
                    return $date;
                }
            }
        }

        return now();
    }

    /**
     * @return array{Carbon, Carbon}
     */
    private function getPeriodBounds(string $period, Carbon $date): array
    {
        $start = $date->copy();

        match ($period) {
            'day' => $start->startOfDay(),
            'week' => $start->startOfWeek(),
            'month' => $start->startOfMonth(),
            'year' => $start->startOfYear(),
        };

        $end = match ($period) {
            'day' => $start->copy()->addDay(),
            'week' => $start->copy()->addWeek(),
            'month' => $start->copy()->addMonth(),
            'year' => $start->copy()->addYear(),
        };

        return [$start, $end];
    }

    private function getPeriodHeading(string $period, Carbon $date): string
    {
        return match ($period) {
            'day' => $date->locale(app()->getLocale())->translatedFormat('l d F Y'),
            'week' => $date->locale(app()->getLocale())->translatedFormat('d/m/Y')
                . ' – ' . $date->copy()->endOfWeek()->locale(app()->getLocale())->translatedFormat('d/m/Y'),
            'month' => $date->locale(app()->getLocale())->translatedFormat('F Y'),
            'year' => $date->format('Y'),
        };
    }

    private function getTicks(string $period, Carbon $start, Carbon $end, int $periodSeconds): array
    {
        $ticks = [];
        $tick = $start->copy();
        $step = match ($period) {
            'day' => '2 hours',
            'week', 'month' => '1 day',
            'year' => '1 month',
        };

        while ($tick->lt($end)) {
            $ticks[] = [
                'label' => match ($period) {
                    'day' => $tick->format('H:i'),
                    'week' => $tick->locale(app()->getLocale())->translatedFormat('D d/m'),
                    'month' => $tick->format('d'),
                    'year' => $tick->locale(app()->getLocale())->translatedFormat('M'),
                },
                'left' => ($start->diffInSeconds($tick) / $periodSeconds) * 100,
            ];
            $tick->modify("+{$step}");
        }

        return $ticks;
    }

    private function getQuarters(Carbon $yearStart, int $periodSeconds): array
    {
        $quarters = [];

        for ($quarter = 1; $quarter <= 4; $quarter++) {
            $start = $yearStart->copy()->month((($quarter - 1) * 3) + 1);
            $end = $start->copy()->addMonths(3);

            $quarters[] = [
                'label' => "T{$quarter}",
                'left' => ($yearStart->diffInSeconds($start) / $periodSeconds) * 100,
                'width' => ($start->diffInSeconds($end) / $periodSeconds) * 100,
            ];
        }

        return $quarters;
    }

    private function prepareRows(array $rows, Carbon $periodStart, Carbon $periodEnd, int $periodSeconds, string $period): array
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

                $type = $event['type'] ?? 'bar';
                $startValue = $event['start'] ?? $event['date'] ?? throw new InvalidArgumentException('Each timeline event must have a start or date.');
                $endValue = $event['end'] ?? $event['start'] ?? $event['date'] ?? $startValue;
                $eventStart = Carbon::parse($startValue);
                $eventEnd = Carbon::parse($endValue);
                $hasExplicitEnd = array_key_exists('end', $event);

                if ($this->isDateOnly($startValue)) {
                    $eventStart->startOfDay();
                }

                if (! $hasExplicitEnd && $type === 'bar' && ! $this->isDateOnly($startValue)) {
                    $eventEnd = $eventStart->copy()->addMinute();
                } elseif ($this->isDateOnly($endValue) && ($type === 'bar' || $hasExplicitEnd)) {
                    $eventEnd->endOfDay();
                }

                if ($eventEnd->lt($eventStart)) {
                    throw new InvalidArgumentException('A timeline event cannot end before it starts.');
                }

                if ($eventStart->gte($periodEnd) || $eventEnd->lt($periodStart)) {
                    continue;
                }

                if (! in_array($type, ['bar', 'milestone', 'note'], true)) {
                    throw new InvalidArgumentException("Unsupported timeline event type [{$type}].");
                }

                $visibleStart = $eventStart->copy()->max($periodStart);
                $visibleEnd = $eventEnd->copy()->min($periodEnd);
                $lane = $event['lane'] ?? null;
                $color = $event['color'] ?? 'blue';
                $label = $event['label'] ?? '';
                $description = $event['description'] ?? '';
                $subevents = $event['subevents'] ?? [];

                if ($lane !== null && (! is_int($lane) || $lane < 0)) {
                    throw new InvalidArgumentException('Timeline event lanes must be non-negative integers.');
                }

                if (! is_string($color) || ! array_key_exists($color, self::COLORS)) {
                    throw new InvalidArgumentException('Timeline event color is not supported.');
                }

                if (! is_string($label) || ! is_string($description)) {
                    throw new InvalidArgumentException('Timeline event labels and descriptions must be strings.');
                }

                if (! is_array($subevents)) {
                    throw new InvalidArgumentException('Timeline event subevents must be an array.');
                }

                if ($subevents !== [] && $type !== 'bar') {
                    throw new InvalidArgumentException('Only timeline bars can contain subevents.');
                }

                if ($subevents !== [] && $eventEnd->equalTo($eventStart)) {
                    throw new InvalidArgumentException('Timeline events with subevents must have a non-zero duration.');
                }

                $events[] = [
                    'start' => $visibleStart,
                    'end' => $visibleEnd,
                    'startLabel' => $period === 'day' ? $visibleStart->format('H:i') : $visibleStart->format('d/m'),
                    'endLabel' => $period === 'day' ? $visibleEnd->format('H:i') : $visibleEnd->format('d/m'),
                    'label' => $label,
                    'description' => $description,
                    'type' => $type,
                    'color' => $color,
                    'lane' => $lane,
                    'subevents' => $this->prepareSubevents(
                        $subevents,
                        $eventStart,
                        $eventEnd,
                        $periodStart,
                        $periodEnd,
                        $periodSeconds,
                        $period,
                        $color,
                    ),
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
                $event['left'] = ($periodStart->diffInSeconds($event['start']) / $periodSeconds) * 100;
                $event['width'] = ($event['start']->diffInSeconds($event['end']) / $periodSeconds) * 100;

                foreach ($event['subevents'] as &$subevent) {
                    $subevent['relativeLeft'] = (($event['start']->diffInSeconds($subevent['start'])) / $event['start']->diffInSeconds($event['end'])) * 100;
                    $subevent['relativeWidth'] = ($subevent['start']->diffInSeconds($subevent['end']) / $event['start']->diffInSeconds($event['end'])) * 100;
                }
                unset($subevent);

                unset($event['sortDate']);
            }
            unset($event);

            $preparedRows[] = [
                'label' => $row['label'],
                'events' => $events,
                'height' => (empty($laneEnds) ? 1 : (max(array_keys($laneEnds)) + 1)) * 76,
            ];
        }

        return $preparedRows;
    }

    private function prepareSubevents(
        array $subevents,
        Carbon $parentStart,
        Carbon $parentEnd,
        Carbon $periodStart,
        Carbon $periodEnd,
        int $periodSeconds,
        string $period,
        string $parentColor,
    ): array {
        $preparedSubevents = [];

        foreach ($subevents as $subevent) {
            if (! is_array($subevent) || ! array_key_exists('start', $subevent) || ! array_key_exists('end', $subevent)) {
                throw new InvalidArgumentException('Each timeline subevent must have start and end dates.');
            }

            if (
                (! is_string($subevent['start']) && ! $subevent['start'] instanceof DateTimeInterface)
                || (! is_string($subevent['end']) && ! $subevent['end'] instanceof DateTimeInterface)
            ) {
                throw new InvalidArgumentException('Timeline subevent start and end dates must be strings or date objects.');
            }

            $start = Carbon::parse($subevent['start']);
            $end = Carbon::parse($subevent['end']);

            if ($this->isDateOnly($subevent['start'])) {
                $start->startOfDay();
            }

            if ($this->isDateOnly($subevent['end'])) {
                $end->endOfDay();
            }

            if ($end->lt($start)) {
                throw new InvalidArgumentException('A timeline subevent cannot end before it starts.');
            }

            if ($start->lt($parentStart) || $end->gt($parentEnd)) {
                throw new InvalidArgumentException('Timeline subevents must fall within their parent event.');
            }

            if ($start->gte($periodEnd) || $end->lt($periodStart)) {
                continue;
            }

            $label = $subevent['label'] ?? '';
            $description = $subevent['description'] ?? '';
            $color = $subevent['color'] ?? $parentColor;

            if (! is_string($label) || ! is_string($description)) {
                throw new InvalidArgumentException('Timeline subevent labels and descriptions must be strings.');
            }

            if (! is_string($color) || ! array_key_exists($color, self::COLORS)) {
                throw new InvalidArgumentException('Timeline subevent color is not supported.');
            }

            $visibleStart = $start->copy()->max($periodStart);
            $visibleEnd = $end->copy()->min($periodEnd);

            $preparedSubevents[] = [
                'start' => $visibleStart,
                'end' => $visibleEnd,
                'startLabel' => $period === 'day' ? $visibleStart->format('H:i') : $visibleStart->format('d/m'),
                'endLabel' => $period === 'day' ? $visibleEnd->format('H:i') : $visibleEnd->format('d/m'),
                'label' => $label,
                'description' => $description,
                'color' => $color,
                'left' => ($periodStart->diffInSeconds($visibleStart) / $periodSeconds) * 100,
                'width' => ($visibleStart->diffInSeconds($visibleEnd) / $periodSeconds) * 100,
            ];
        }

        return $preparedSubevents;
    }

    private function isDateOnly(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    }
}
