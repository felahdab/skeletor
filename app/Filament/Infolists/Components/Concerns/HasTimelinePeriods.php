<?php

namespace App\Filament\Infolists\Components\Concerns;

use Closure;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

trait HasTimelinePeriods
{
    protected string | Closure $period = 'year';

    protected string | int | DateTimeInterface | Closure | null $periodDate = null;

    protected ?string $periodStatePath = null;

    protected array | Closure | null $periodOptions = null;

    protected ?string $periodOptionsStatePath = null;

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

    private function validatePeriodOptions(mixed $periods): ?array
    {
        if ($periods === null) {
            return null;
        }

        if (! is_array($periods) || ! array_is_list($periods) || $periods === []) {
            throw new InvalidArgumentException('Timeline period options must be a non-empty list.');
        }

        foreach ($periods as $period) {
            if (! is_string($period) || ! in_array($period, ['day', 'week', 'month', 'year'], true)) {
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
}
