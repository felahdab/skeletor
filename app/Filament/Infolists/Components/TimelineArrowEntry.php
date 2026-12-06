<?php

namespace App\Filament\Infolists\Components;

use App\Filament\Infolists\Components\Concerns\ExportsTimelineToPdf;
use App\Filament\Infolists\Components\Concerns\HasTimelinePeriods;
use Closure;
use DateTimeInterface;
use Filament\Actions\Action;
use Filament\Infolists\Components\ViewEntry;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class TimelineArrowEntry extends ViewEntry
{
    use ExportsTimelineToPdf;
    use HasTimelinePeriods;

    protected string $view = 'filament.infolists.components.timeline-arrow-entry';

    protected array | Closure $commentColors = ['red', 'green'];

    protected array | Closure $commentLabels = ['Commentaire 1', 'Commentaire 2'];

    private const LANE_HEIGHT = 88;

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
                ->action(fn (TimelineArrowEntry $component) => $component->downloadPdf()),
        ];
    }

    protected function getTimelinePdfView(): string
    {
        return 'filament.infolists.components.timeline-arrow-entry-pdf';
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

        $date = $this->periodStatePath === null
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
        $commentColors = $this->validateArrowCommentColors($this->evaluate($this->commentColors));
        $commentLabels = $this->validateArrowCommentLabels($this->evaluate($this->commentLabels));
        $timelineRows = $this->prepareArrowRows(
            $rows,
            $period,
            $periodStart,
            $periodEnd,
            $periodSeconds,
            $commentColors,
            $commentLabels,
        );
        $timelineColors = TimelineColorPalette::COLORS;

        foreach ($timelineRows as $row) {
            foreach ($row['events'] as $event) {
                $timelineColors[$event['color']] ??= $event['color'];
            }
        }

        return [
            ...parent::getViewData(),
            'timelinePeriod' => $period,
            'timelineHeading' => $this->getPeriodHeading($period, $anchor),
            'timelinePeriodStart' => $periodStart,
            'timelinePeriodEnd' => $periodEnd,
            'timelineTicks' => $this->getTicks($period, $periodStart, $periodEnd, $periodSeconds),
            'timelineRows' => $timelineRows,
            'timelineColors' => $timelineColors,
            'timelineEventLaneHeight' => self::LANE_HEIGHT,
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

    private function prepareArrowRows(
        array $rows,
        string $period,
        Carbon $periodStart,
        Carbon $periodEnd,
        int $periodSeconds,
        array $commentColors,
        array $commentLabels,
    ): array {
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

                $startValue = $event['start'] ?? throw new InvalidArgumentException('Each arrow event must have a start date.');
                $endValue = $event['end'] ?? throw new InvalidArgumentException('Each arrow event must have an end date.');
                $label = $event['label'] ?? throw new InvalidArgumentException('Each arrow event must have a label.');
                $color = empty($event['color']) ?  'blue' : $event['color'];
                $comments = $event['comments'] ?? [];

                if ((! is_string($startValue) && ! $startValue instanceof DateTimeInterface)
                    || (! is_string($endValue) && ! $endValue instanceof DateTimeInterface)) {
                    throw new InvalidArgumentException('Arrow event start and end dates must be strings or date objects.');
                }

                if (! is_string($label) || trim($label) === '') {
                    throw new InvalidArgumentException('Arrow event labels must be non-empty strings.');
                }

                if (! is_string($color) || (
                    ! array_key_exists($color, TimelineColorPalette::COLORS)
                    && preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/iD', $color) !== 1
                )) {
                    ddd($color);
                    throw new InvalidArgumentException('Arrow event color is not supported.');
                }

                if (! is_array($comments) || ! array_is_list($comments) || count($comments) > 2) {
                    throw new InvalidArgumentException('Arrow events may have up to two comments.');
                }

                foreach ($comments as $comment) {
                    if (! is_string($comment)) {
                        throw new InvalidArgumentException('Arrow event comments must be strings.');
                    }
                }

                $eventStart = Carbon::parse($startValue);
                $eventEnd = Carbon::parse($endValue);

                if ($this->isDateOnly($startValue)) {
                    $eventStart->startOfDay();
                }

                if ($this->isDateOnly($endValue)) {
                    $eventEnd->endOfDay();
                }

                if ($eventEnd->lessThanOrEqualTo($eventStart)) {
                    throw new InvalidArgumentException('An arrow event must end after it starts.');
                }

                if ($eventStart->greaterThanOrEqualTo($periodEnd) || $eventEnd->lessThan($periodStart)) {
                    continue;
                }

                $visibleStart = $eventStart->copy()->max($periodStart);
                $visibleEnd = $eventEnd->copy()->min($periodEnd);
                $events[] = [
                    'start' => $visibleStart,
                    'end' => $visibleEnd,
                    'startLabel' => $period === 'day' ? $visibleStart->format('H:i') : $visibleStart->format('d/m'),
                    'endLabel' => $period === 'day' ? $visibleEnd->format('H:i') : $visibleEnd->format('d/m'),
                    'label' => $label,
                    'color' => $color,
                    'left' => ($periodStart->diffInSeconds($visibleStart) / $periodSeconds) * 100,
                    'width' => ($visibleStart->diffInSeconds($visibleEnd) / $periodSeconds) * 100,
                    'lane' => 0,
                    'comments' => array_map(
                        fn (string $text, int $index): array => [
                            'label' => $commentLabels[$index],
                            'text' => $text,
                            'color' => TimelineColorPalette::COLORS[$commentColors[$index]],
                        ],
                        $comments,
                        array_keys($comments),
                    ),
                ];
            }

            usort($events, fn (array $first, array $second): int => $first['start']->getTimestamp() <=> $second['start']->getTimestamp());

            foreach ($events as $index => &$event) {
                $event['lane'] = $index;
            }
            unset($event);

            $preparedRows[] = [
                'label' => $row['label'],
                'events' => $events,
                'height' => max(self::LANE_HEIGHT, (count($events) * self::LANE_HEIGHT) + 8),
            ];
        }

        return $preparedRows;
    }

    private function validateArrowCommentColors(mixed $colors): array
    {
        if (! is_array($colors) || ! array_is_list($colors) || count($colors) !== 2) {
            throw new InvalidArgumentException('An arrow timeline must define exactly two comment colors.');
        }

        foreach ($colors as $color) {
            if (! is_string($color) || ! array_key_exists($color, TimelineColorPalette::COLORS)) {
                throw new InvalidArgumentException('Arrow timeline comment colors must use supported color names.');
            }
        }

        return $colors;
    }

    private function validateArrowCommentLabels(mixed $labels): array
    {
        if (! is_array($labels) || ! array_is_list($labels) || count($labels) !== 2) {
            throw new InvalidArgumentException('An arrow timeline must define exactly two non-empty comment labels.');
        }

        foreach ($labels as $label) {
            if (! is_string($label) || trim($label) === '') {
                throw new InvalidArgumentException('An arrow timeline must define exactly two non-empty comment labels.');
            }
        }

        return array_map(fn (string $label): string => trim($label), $labels);
    }

    private function isDateOnly(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    }
}
