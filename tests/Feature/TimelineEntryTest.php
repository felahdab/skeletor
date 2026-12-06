<?php

use App\Filament\Infolists\Components\TimelineEntry;
use Filament\Schemas\Schema;

it('positions and sorts events on the requested calendar year', function () {
    $entry = TimelineEntry::make('schedule')
        ->year(2024)
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    ['start' => '2024-12-31', 'end' => '2025-01-03', 'label' => 'Passage'],
                    ['start' => '2024-03-01', 'end' => '2024-03-31', 'label' => 'Mars'],
                    ['date' => '2024-08-01', 'type' => 'milestone', 'label' => 'Jalon', 'color' => 'red'],
                    ['date' => '2024-10-13', 'type' => 'note', 'label' => 'Essais', 'description' => 'À la mer', 'color' => 'pink'],
                ],
            ],
        ]);

    $data = $entry->getViewData();
    $events = $data['timelineRows'][0]['events'];
    $passage = collect($events)->firstWhere('label', 'Passage');
    $livewire = new class extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
    {
        use \Filament\Schemas\Concerns\InteractsWithSchemas;
    };

    $entry->container(Schema::make($livewire));
    $html = $entry->toHtml();

    expect($data['timelinePeriod'])->toBe('year')
        ->and($data['timelineHeading'])->toBe('2024')
        ->and(count($data['timelineTicks']))->toBe(12)
        ->and(array_column($data['timelineQuarters'], 'label'))->toBe(['T1', 'T2', 'T3', 'T4'])
        ->and(array_column($events, 'label'))->toBe(['Mars', 'Jalon', 'Essais', 'Passage'])
        ->and($events[0]['left'])->toBeGreaterThan(15)
        ->and($events[0]['left'])->toBeLessThan(17)
        ->and($passage['width'])->toBeGreaterThan(0)
        ->and($passage['width'])->toBeLessThan(1)
        ->and($html)->toContain('Passage', '2024', 'fi-timeline-bar', 'fi-timeline-milestone', 'fi-timeline-note', 'À la mer');
});

it('positions activities to the minute on a daily timeline', function () {
    $entry = TimelineEntry::make('schedule')
        ->period('day', '2026-03-15')
        ->state([
            [
                'label' => 'Équipage',
                'events' => [
                    [
                        'start' => '2026-03-15 08:15',
                        'end' => '2026-03-15 08:30',
                        'label' => 'Briefing',
                    ],
                    [
                        'start' => '2026-03-15 10:00',
                        'end' => '2026-03-15 12:00',
                        'label' => 'Exercice',
                    ],
                    [
                        'start' => '2026-03-15 15:00',
                        'label' => 'Point minute',
                    ],
                ],
            ],
        ]);

    $data = $entry->getViewData();
    $events = $data['timelineRows'][0]['events'];

    expect($data['timelinePeriod'])->toBe('day')
        ->and(count($data['timelineTicks']))->toBe(12)
        ->and($events[0]['startLabel'])->toBe('08:15')
        ->and($events[0]['endLabel'])->toBe('08:30')
        ->and($events[0]['left'])->toBe(round((8 * 60 + 15) / (24 * 60) * 100, 4))
        ->and(round($events[0]['width'], 4))->toBe(round(15 / (24 * 60) * 100, 4))
        ->and($events[1]['startLabel'])->toBe('10:00')
        ->and($events[1]['endLabel'])->toBe('12:00')
        ->and(round($events[1]['width'], 4))->toBe(round(2 * 60 / (24 * 60) * 100, 4))
        ->and($events[2]['endLabel'])->toBe('15:01')
        ->and(round($events[2]['width'], 4))->toBe(round(1 / (24 * 60) * 100, 4));
});

it('positions subevents below their parent bar', function () {
    $entry = TimelineEntry::make('schedule')
        ->year(2025)
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2025-03-01',
                        'end' => '2025-03-31',
                        'label' => 'Arrêt technique',
                        'subevents' => [
                            [
                                'start' => '2025-03-05',
                                'end' => '2025-03-10',
                                'label' => 'Inspection',
                            ],
                            [
                                'start' => '2025-03-15',
                                'end' => '2025-03-20',
                                'label' => 'Essais',
                                'color' => 'green',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

    $event = $entry->getViewData()['timelineRows'][0]['events'][0];
    $livewire = new class extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
    {
        use \Filament\Schemas\Concerns\InteractsWithSchemas;
    };

    $entry->container(Schema::make($livewire));
    $html = $entry->toHtml();

    expect(count($event['subevents']))->toBe(2)
        ->and($event['subevents'][0]['left'])->toBeGreaterThan($event['left'])
        ->and($event['subevents'][1]['left'])->toBeGreaterThan($event['subevents'][0]['left'])
        ->and($event['subevents'][0]['relativeLeft'])->toBeGreaterThan(0)
        ->and($event['subevents'][0]['relativeWidth'])->toBeGreaterThan(0)
        ->and($event['subevents'][0]['color'])->toBe('blue')
        ->and($event['subevents'][1]['color'])->toBe('green')
        ->and($event['lane'])->toBe(0)
        ->and($html)->toContain('fi-timeline-subevent-bar', 'Inspection', 'Essais', 'white-space: nowrap');
});

it('rejects subevents that fall outside their parent event', function () {
    TimelineEntry::make('schedule')
        ->year(2025)
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2025-03-01',
                        'end' => '2025-03-10',
                        'label' => 'Arrêt technique',
                        'subevents' => [
                            [
                                'start' => '2025-03-09',
                                'end' => '2025-03-11',
                                'label' => 'Hors intervalle',
                            ],
                        ],
                    ],
                ],
            ],
        ])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'Timeline subevents must fall within their parent event.');

it('assigns overlapping events to separate lanes', function () {
    $entry = TimelineEntry::make('schedule')
        ->year(2025)
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    ['start' => '2025-05-01', 'end' => '2025-05-20', 'label' => 'A'],
                    ['start' => '2025-05-10', 'end' => '2025-05-25', 'label' => 'B'],
                    ['start' => '2025-05-21', 'end' => '2025-05-30', 'label' => 'C'],
                ],
            ],
        ]);

    $events = $entry->getViewData()['timelineRows'][0]['events'];

    expect(array_column($events, 'lane'))->toBe([0, 1, 0]);
});

it('rejects events that end before they start', function () {
    TimelineEntry::make('schedule')
        ->year(2025)
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    ['start' => '2025-05-20', 'end' => '2025-05-01', 'label' => 'Invalide'],
                ],
            ],
        ])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'A timeline event cannot end before it starts.');

it('rejects an invalid row shape', function () {
    TimelineEntry::make('schedule')
        ->year(2025)
        ->state([['events' => []]])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'Each timeline row must have a string label and an events array.');

it('rejects unsupported timeline periods', function () {
    TimelineEntry::make('schedule')
        ->period('hour', '2026-03-15')
        ->state([])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'Timeline period must be day, week, month, or year.');
