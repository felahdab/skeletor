<?php

namespace App\Filament\Infolists\Components;

use Barryvdh\DomPDF\Facade\Pdf;
use Closure;
use DateTimeInterface;
use Filament\Actions\Action;
use Filament\Infolists\Components\ViewEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TimelineEntry extends ViewEntry
{
    protected string $view = 'filament.infolists.components.timeline-entry';

    private const EVENT_DETAIL_BOTTOM_SPACING = 12;

    private const EVENT_BASE_TOP_SPACING = 8;

    private const EVENT_TOP_SPACING = 24;

    protected string | Closure $period = 'year';

    protected string | int | DateTimeInterface | Closure | null $periodDate = null;

    protected ?string $periodStatePath = null;

    protected array | Closure | null $periodOptions = null;

    protected ?string $periodOptionsStatePath = null;

    protected array | Closure $commentColors = ['red', 'green', 'purple'];

    protected array | Closure $commentLabels = ['Commentaire 1', 'Commentaire 2', 'Commentaire 3'];

    protected array | Closure $subeventStyles = [];

    protected bool | Closure $weekByDay = false;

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

    public function periodStatePath(string $path): static
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)*$/D', $path) !== 1) {
            throw new InvalidArgumentException('Timeline period state path must be a valid Livewire property path.');
        }

        $this->periodStatePath = $path;

        return $this;
    }

    /**
     * @param  array<int, string> | Closure  $periods
     */
    public function periodOptions(array | Closure $periods, string $statePath): static
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)*$/D', $statePath) !== 1) {
            throw new InvalidArgumentException('Timeline period options state path must be a valid Livewire property path.');
        }

        $this->periodOptions = $periods;
        $this->periodOptionsStatePath = $statePath;

        return $this;
    }

    /**
     * @param  array<int, string> | Closure  $colors
     */
    public function commentColors(array | Closure $colors): static
    {
        $this->commentColors = $colors;

        return $this;
    }

    /**
     * @param  array<int, string> | Closure  $labels
     */
    public function commentLabels(array | Closure $labels): static
    {
        $this->commentLabels = $labels;

        return $this;
    }

    /**
     * @param  array<string, array{color: string, thickness: string}> | Closure  $styles
     */
    public function subeventStyles(array | Closure $styles): static
    {
        $this->subeventStyles = $styles;

        return $this;
    }

    public function weekByDay(bool | Closure $condition = true): static
    {
        $this->weekByDay = $condition;

        return $this;
    }

    public function getViewData(): array
    {
        $rows = $this->getState() ?? [];

        if (! is_array($rows)) {
            throw new InvalidArgumentException('Timeline state must be an array of rows.');
        }

        $periodOptions = $this->validatePeriodOptions(
            $this->periodOptions === null ? null : $this->evaluate($this->periodOptions),
        );
        $period = $this->periodOptionsStatePath === null
            ? $this->evaluate($this->period)
            : data_get($this->getLivewire(), $this->periodOptionsStatePath) ?? $this->evaluate($this->period);

        if (
            ! is_string($period)
            || ! in_array($period, ['day', 'week', 'month', 'year'], true)
            || ($periodOptions !== null && ! in_array($period, $periodOptions, true))
        ) {
            throw new InvalidArgumentException('Timeline period must be day, week, month, or year.');
        }

        $weekByDay = $this->evaluate($this->weekByDay);

        if (! is_bool($weekByDay)) {
            throw new InvalidArgumentException('Timeline week-by-day mode must be enabled or disabled.');
        }

        if ($weekByDay && $period !== 'week') {
            throw new InvalidArgumentException('Timeline week-by-day mode requires the week period.');
        }

        $date = ($this->periodStatePath === null)
            ? null
            : data_get($this->getLivewire(), $this->periodStatePath);
        $date ??= $this->evaluate($this->periodDate) ?? $this->inferDate($rows);

        if (is_int($date)) {
            $date = Carbon::create($date, 1, 1);
        } elseif (! $date instanceof DateTimeInterface && ! is_string($date)) {
            throw new InvalidArgumentException('Timeline period date must be a date or a year.');
        }

        $anchor = Carbon::parse($date);
        [$periodStart, $periodEnd] = $this->getPeriodBounds($period, $anchor);
        $periodSeconds = $periodStart->diffInSeconds($periodEnd);
        $commentColors = $this->validateCommentColors($this->evaluate($this->commentColors));
        $commentLabels = $this->validateCommentLabels($this->evaluate($this->commentLabels));
        $subeventStyles = $this->prepareSubeventStyles($this->evaluate($this->subeventStyles));
        $legendSubeventStyles = array_values($subeventStyles);
        $preparedRows = $this->prepareRows(
            $rows,
            $periodStart,
            $periodEnd,
            $periodSeconds,
            $period,
            $commentColors,
            $commentLabels,
            $subeventStyles,
            preserveRequestedLanes: $weekByDay,
        );
        $timelineTicks = $weekByDay
            ? $this->getHourlyTicks()
            : $this->getTicks($period, $periodStart, $periodEnd, $periodSeconds);

        if ($legendSubeventStyles === []) {
            $legendSubeventStyles[] = ['color' => self::COLORS['gray'], 'thickness' => '3px'];
        }

        if (count($legendSubeventStyles) === 1) {
            $legendSubeventStyles[] = $legendSubeventStyles[0];
        }

        return [
            ...parent::getViewData(),
            'timelinePeriod' => $period,
            'timelineDisplayMode' => $weekByDay ? 'week-by-day' : 'period',
            'timelineHeading' => $this->getPeriodHeading($period, $anchor),
            'timelineQuarters' => (! $weekByDay && $period === 'year') ? $this->getQuarters($periodStart, $periodSeconds) : [],
            'timelineTicks' => $timelineTicks,
            'timelineRows' => $weekByDay
                ? $this->prepareWeekByDayRows($preparedRows, $periodStart)
                : $preparedRows,
            'timelineEventTopSpacing' => self::EVENT_TOP_SPACING,
            'timelineColors' => self::COLORS,
            'timelineCommentColors' => array_map(fn (string $color): string => self::COLORS[$color], $commentColors),
            'timelineCommentLabels' => $commentLabels,
            'timelineSubeventStyles' => $subeventStyles,
            'timelineLegendSubeventStyles' => array_slice($legendSubeventStyles, 0, 2),
            'timelineNavigation' => $this->periodStatePath === null ? null : [
                'statePath' => $this->periodStatePath,
                'previousDate' => $this->getAdjacentPeriodDate($periodStart, $period, -1),
                'nextDate' => $this->getAdjacentPeriodDate($periodStart, $period, 1),
            ],
            'timelinePeriodOptions' => $periodOptions === null ? [] : [
                'statePath' => $this->periodOptionsStatePath,
                'options' => $periodOptions,
                'current' => $period,
            ],
        ];
    }

    /**
     * @return array<Action>
     */
    public function getDefaultActions(): array
    {
        return [
            Action::make('exportPdf')
                ->label('Exporter en PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn (TimelineEntry $component) => $component->downloadPdf()),
        ];
    }

    public function downloadPdf()
    {
        $data = $this->getViewData();
        $filename = 'chronologie-' . Str::slug($data['timelineHeading']) . '.pdf';

        $pdf = Pdf::loadView('filament.infolists.components.timeline-entry-pdf', $data)
            ->setPaper('a4', 'landscape');

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf->output();
            },
            $filename,
            ['Content-Type' => 'application/pdf'],
        );
    }

    private function validatePeriodOptions(mixed $periods): ?array
    {
        if ($periods === null) {
            return null;
        }

        if (! is_array($periods) || ! array_is_list($periods) || $periods === []) {
            throw new InvalidArgumentException('Timeline period options must be a non-empty list.');
        }

        foreach ($periods as $period) {
            if (
                ! is_string($period)
                || ! in_array($period, ['day', 'week', 'month', 'year'], true)
            ) {
                throw new InvalidArgumentException('Timeline period options must contain only day, week, month, or year.');
            }
        }

        if (count(array_unique($periods)) !== count($periods)) {
            throw new InvalidArgumentException('Timeline period options cannot contain duplicates.');
        }

        $periodOrder = ['day', 'week', 'month', 'year'];

        usort(
            $periods,
            fn (string $first, string $second): int => array_search($first, $periodOrder, true) <=> array_search($second, $periodOrder, true),
        );

        return $periods;
    }

    private function getAdjacentPeriodDate(Carbon $periodStart, string $period, int $direction): int | string
    {
        $adjacentDate = $periodStart->copy()->modify(match ($period) {
            'day' => "{$direction} day",
            'week' => "{$direction} week",
            'month' => "{$direction} month",
            'year' => "{$direction} year",
        });

        return $period === 'year' && $this->periodOptionsStatePath === null
            ? $adjacentDate->year
            : $adjacentDate->toDateString();
    }

    private function prepareSubeventStyles(mixed $styles): array
    {
        if (! is_array($styles)) {
            throw new InvalidArgumentException('Timeline subevent styles must be an array indexed by subevent type.');
        }

        $thicknesses = [
            'small' => '3px',
            'medium' => '6px',
            'large' => '10px',
        ];
        $preparedStyles = [];

        foreach ($styles as $type => $style) {
            if (! is_string($type) || ! is_array($style)) {
                throw new InvalidArgumentException('Each timeline subevent style must be configured by a string type.');
            }

            $color = $style['color'] ?? null;
            $thickness = $style['thickness'] ?? null;

            if (! is_string($color) || ! array_key_exists($color, self::COLORS)) {
                throw new InvalidArgumentException("Timeline subevent type [{$type}] has an unsupported color.");
            }

            if (! is_string($thickness) || ! array_key_exists($thickness, $thicknesses)) {
                throw new InvalidArgumentException("Timeline subevent type [{$type}] must have a small, medium, or large thickness.");
            }

            $preparedStyles[$type] = [
                'color' => self::COLORS[$color],
                'thickness' => $thicknesses[$thickness],
            ];
        }

        return $preparedStyles;
    }

    private function validateCommentColors(mixed $colors): array
    {
        if (! is_array($colors) || ! array_is_list($colors) || count($colors) !== 3) {
            throw new InvalidArgumentException('A timeline must define exactly three comment colors.');
        }

        foreach ($colors as $color) {
            if (! is_string($color) || ! array_key_exists($color, self::COLORS)) {
                throw new InvalidArgumentException('Timeline comment colors must use supported color names.');
            }
        }

        return $colors;
    }

    private function validateCommentLabels(mixed $labels): array
    {
        if (
            ! is_array($labels)
            || ! array_is_list($labels)
            || count($labels) !== 3
        ) {
            throw new InvalidArgumentException('A timeline must define exactly three non-empty comment labels.');
        }

        foreach ($labels as $label) {
            if (! is_string($label) || trim($label) === '') {
                throw new InvalidArgumentException('A timeline must define exactly three non-empty comment labels.');
            }
        }

        return array_map(fn (string $label): string => trim($label), $labels);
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

    private function getHourlyTicks(): array
    {
        return array_map(
            fn (int $hour): array => [
                'label' => sprintf('%02d:00', $hour),
                'left' => ($hour / 24) * 100,
            ],
            range(0, 22, 2),
        );
    }

    private function getSecondsIntoDay(Carbon $date, Carbon $dayEnd): int
    {
        if ($date->greaterThanOrEqualTo($dayEnd)) {
            return 86400;
        }

        return ($date->hour * 3600) + ($date->minute * 60) + $date->second;
    }

    private function prepareWeekByDayRows(array $rows, Carbon $weekStart): array
    {
        $preparedRows = [];

        for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
            $dayStart = $weekStart->copy()->addDays($dayOffset)->startOfDay();
            $dayEnd = $dayStart->copy()->addDay();
            $events = [];

            foreach ($rows as $row) {
                foreach ($row['events'] as $event) {
                    $eventStart = $event['start'];
                    $eventEnd = $event['end'];
                    $isPointEvent = $eventStart->equalTo($eventEnd);
                    $intersectsDay = $isPointEvent
                        ? $eventStart->gte($dayStart) && $eventStart->lt($dayEnd)
                        : $eventStart->lt($dayEnd) && $eventEnd->gt($dayStart);

                    if (! $intersectsDay) {
                        continue;
                    }

                    $visibleStart = $eventStart->copy()->max($dayStart);
                    $visibleEnd = $eventEnd->copy()->min($dayEnd);
                    $visibleStartSeconds = $this->getSecondsIntoDay($visibleStart, $dayEnd);
                    $visibleEndSeconds = $this->getSecondsIntoDay($visibleEnd, $dayEnd);
                    $durationSeconds = $visibleEndSeconds - $visibleStartSeconds;
                    $subevents = [];

                    foreach ($event['subevents'] as $subevent) {
                        $isPointSubevent = $subevent['start']->equalTo($subevent['end']);
                        $intersectsDay = $isPointSubevent
                            ? $subevent['start']->gte($dayStart) && $subevent['start']->lt($dayEnd)
                            : $subevent['start']->lt($dayEnd) && $subevent['end']->gt($dayStart);

                        if (! $intersectsDay) {
                            continue;
                        }

                        $subeventStart = $subevent['start']->copy()->max($dayStart);
                        $subeventEnd = $subevent['end']->copy()->min($dayEnd);
                        $subeventStartSeconds = $this->getSecondsIntoDay($subeventStart, $dayEnd);
                        $subeventEndSeconds = $this->getSecondsIntoDay($subeventEnd, $dayEnd);
                        $subeventDuration = $subeventEndSeconds - $subeventStartSeconds;

                        $subevents[] = [
                            ...$subevent,
                            'start' => $subeventStart,
                            'end' => $subeventEnd,
                            'startLabel' => $subeventStart->format('H:i'),
                            'endLabel' => $subeventEnd->format('H:i'),
                            'relativeLeft' => $durationSeconds === 0
                                ? 0
                                : (($subeventStartSeconds - $visibleStartSeconds) / $durationSeconds) * 100,
                            'relativeWidth' => $durationSeconds === 0
                                ? 0
                                : ($subeventDuration / $durationSeconds) * 100,
                        ];
                    }

                    $events[] = [
                        ...$event,
                        'start' => $visibleStart,
                        'end' => $visibleEnd,
                        'startLabel' => $visibleStart->format('H:i'),
                        'endLabel' => $visibleEnd->format('H:i'),
                        'subevents' => $subevents,
                        'left' => ($visibleStartSeconds / 86400) * 100,
                        'width' => ($durationSeconds / 86400) * 100,
                    ];
                }
            }

            usort($events, fn (array $first, array $second): int => $first['start']->getTimestamp() <=> $second['start']->getTimestamp());

            $laneEnds = [];
            $laneDetailHeight = 0;

            foreach ($events as &$event) {
                $lane = $event['requestedLane'];

                if ($lane === null) {
                    $lane = 0;

                    while (isset($laneEnds[$lane]) && $laneEnds[$lane] >= $event['start']->getTimestamp()) {
                        $lane++;
                    }
                }

                $event['lane'] = $lane;
                $laneEnds[$lane] = $event['end']->getTimestamp();

                $lastSubeventLane = empty($event['subevents'])
                    ? -1
                    : max(array_column($event['subevents'], 'lane'));
                $lastSubeventThickness = 0;

                foreach ($event['subevents'] as $subevent) {
                    if ($subevent['lane'] === $lastSubeventLane) {
                        $lastSubeventThickness = max($lastSubeventThickness, (int) rtrim($subevent['thickness'], 'px'));
                    }
                }

                $event['commentsOffset'] = empty($event['subevents'])
                    ? 8
                    : 8 + ($lastSubeventLane * 14) + $lastSubeventThickness;
                $eventDetailHeight = empty($event['subevents'])
                    ? 0
                    : 20 + ($lastSubeventLane * 14) + $lastSubeventThickness + 8;

                if ($event['comments'] !== []) {
                    $eventDetailHeight = max(
                        $eventDetailHeight,
                        16 + $event['commentsOffset'] + 42 + 8 + self::EVENT_DETAIL_BOTTOM_SPACING,
                    );
                }

                $laneDetailHeight = max($laneDetailHeight, $eventDetailHeight);
                unset($event['requestedLane']);
            }
            unset($event);

            $laneHeight = max(76, $laneDetailHeight + (self::EVENT_TOP_SPACING - self::EVENT_BASE_TOP_SPACING));
            $preparedRows[] = [
                'label' => $dayStart->locale(app()->getLocale())->translatedFormat('l d F'),
                'events' => $events,
                'laneHeight' => $laneHeight,
                'height' => (empty($laneEnds) ? 1 : (max(array_keys($laneEnds)) + 1)) * $laneHeight,
            ];
        }

        return $preparedRows;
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

    private function prepareRows(
        array $rows,
        Carbon $periodStart,
        Carbon $periodEnd,
        int $periodSeconds,
        string $period,
        array $commentColors,
        array $commentLabels,
        array $subeventStyles,
        bool $preserveRequestedLanes = false,
    ): array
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
                $comments = $event['comments'] ?? [];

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

                if (! is_array($comments) || ! array_is_list($comments) || count($comments) > 3) {
                    throw new InvalidArgumentException('Timeline event comments must be a list of up to three strings.');
                }

                foreach ($comments as $comment) {
                    if (! is_string($comment)) {
                        throw new InvalidArgumentException('Timeline event comments must be strings.');
                    }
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
                    'requestedLane' => $lane,
                    'subevents' => $this->prepareSubevents(
                        $subevents,
                        $eventStart,
                        $eventEnd,
                        $periodStart,
                        $periodEnd,
                        $periodSeconds,
                        $period,
                        $subeventStyles,
                    ),
                    'comments' => $comments === []
                        ? []
                        : array_map(
                            fn (string $comment, int $index): array => [
                                'label' => $commentLabels[$index],
                                'text' => $comment,
                                'color' => self::COLORS[$commentColors[$index]],
                            ],
                            array_pad($comments, 3, ''),
                            array_keys(array_pad($comments, 3, '')),
                        ),
                    'sortDate' => $visibleStart->getTimestamp(),
                ];
            }

            usort($events, fn (array $a, array $b): int => $a['sortDate'] <=> $b['sortDate']);

            $laneEnds = [];
            $laneDetailHeight = 0;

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

                $subeventLaneCount = empty($event['subevents'])
                    ? 0
                    : max(array_column($event['subevents'], 'lane')) + 1;
                $eventDetailHeight = 0;
                $lastSubeventLane = $subeventLaneCount - 1;
                $lastSubeventThickness = 0;

                foreach ($event['subevents'] as &$subevent) {
                    $subevent['relativeLeft'] = (($event['start']->diffInSeconds($subevent['start'])) / $event['start']->diffInSeconds($event['end'])) * 100;
                    $subevent['relativeWidth'] = ($subevent['start']->diffInSeconds($subevent['end']) / $event['start']->diffInSeconds($event['end'])) * 100;
                    $subeventThickness = (int) rtrim($subevent['thickness'], 'px');
                    $eventDetailHeight = max(
                        $eventDetailHeight,
                        20 + ($subevent['lane'] * 14) + $subeventThickness + 8,
                    );

                    if ($subevent['lane'] === $lastSubeventLane) {
                        $lastSubeventThickness = max($lastSubeventThickness, $subeventThickness);
                    }
                }
                unset($subevent);

                $event['commentsOffset'] = empty($event['subevents'])
                    ? 8
                    : 8 + ($lastSubeventLane * 14) + $lastSubeventThickness;

                if ($event['comments'] !== []) {
                    $eventDetailHeight = max(
                        $eventDetailHeight,
                        16 + $event['commentsOffset'] + 42 + 8 + self::EVENT_DETAIL_BOTTOM_SPACING,
                    );
                }

                $laneDetailHeight = max($laneDetailHeight, $eventDetailHeight);
                unset($event['sortDate']);

                if (! $preserveRequestedLanes) {
                    unset($event['requestedLane']);
                }
            }
            unset($event);

            $laneHeight = max(76, $laneDetailHeight + (self::EVENT_TOP_SPACING - self::EVENT_BASE_TOP_SPACING));

            $preparedRows[] = [
                'label' => $row['label'],
                'events' => $events,
                'laneHeight' => $laneHeight,
                'height' => (empty($laneEnds) ? 1 : (max(array_keys($laneEnds)) + 1)) * $laneHeight,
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
        array $subeventStyles,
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

            $type = $subevent['type'] ?? null;

            if (array_key_exists('label', $subevent)) {
                throw new InvalidArgumentException('Timeline subevents cannot have a label.');
            }

            if (! is_string($type) || $type === '') {
                throw new InvalidArgumentException('Each timeline subevent must have a type.');
            }

            if (! array_key_exists($type, $subeventStyles)) {
                throw new InvalidArgumentException("Timeline subevent type [{$type}] has no global style configured.");
            }

            if ($start->gte($periodEnd) || $end->lt($periodStart)) {
                continue;
            }

            $visibleStart = $start->copy()->max($periodStart);
            $visibleEnd = $end->copy()->min($periodEnd);

            $preparedSubevents[] = [
                'start' => $visibleStart,
                'end' => $visibleEnd,
                'startLabel' => $period === 'day' ? $visibleStart->format('H:i') : $visibleStart->format('d/m'),
                'endLabel' => $period === 'day' ? $visibleEnd->format('H:i') : $visibleEnd->format('d/m'),
                'type' => $type,
                'color' => $subeventStyles[$type]['color'],
                'thickness' => $subeventStyles[$type]['thickness'],
                'left' => ($periodStart->diffInSeconds($visibleStart) / $periodSeconds) * 100,
                'width' => ($visibleStart->diffInSeconds($visibleEnd) / $periodSeconds) * 100,
            ];
        }

        usort($preparedSubevents, fn (array $a, array $b): int => $a['start']->getTimestamp() <=> $b['start']->getTimestamp());

        $laneEnds = [];

        foreach ($preparedSubevents as &$subevent) {
            $lane = 0;

            while (isset($laneEnds[$lane]) && $laneEnds[$lane] > $subevent['start']->getTimestamp()) {
                $lane++;
            }

            $subevent['lane'] = $lane;
            $laneEnds[$lane] = $subevent['end']->getTimestamp();
        }
        unset($subevent);

        return $preparedSubevents;
    }

    private function isDateOnly(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    }
}
