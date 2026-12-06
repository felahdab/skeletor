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
                    ['date' => '2024-08-01', 'type' => 'milestone', 'label' => 'Jalon', 'color' => 'red', 'comments' => ['Commentaire jalon']],
                    ['date' => '2024-10-13', 'type' => 'note', 'label' => 'Essais', 'description' => 'À la mer', 'color' => 'pink', 'comments' => ['Commentaire annotation']],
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
        ->and($html)->toContain('Passage', '2024', 'fi-timeline-bar', 'fi-timeline-milestone', 'fi-timeline-note', 'À la mer', 'Commentaire jalon', 'Commentaire annotation', 'top: 24px');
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

it('displays a selected week as seven daily timelines with minute precision', function () {
    $entry = TimelineEntry::make('schedule')
        ->period('week', '2026-03-16')
        ->weekByDay()
        ->state([
            [
                'label' => 'Équipage',
                'events' => [
                    [
                        'start' => '2026-03-17 22:30',
                        'end' => '2026-03-18 00:30',
                        'label' => 'Exercice de nuit',
                        'subevents' => [
                            [
                                'start' => '2026-03-17 23:00',
                                'end' => '2026-03-18 00:30',
                                'type' => 'exercise',
                            ],
                        ],
                    ],
                    [
                        'start' => '2026-03-18 09:15',
                        'end' => '2026-03-18 09:45',
                        'label' => 'Briefing',
                    ],
                ],
            ],
        ])
        ->subeventStyles([
            'exercise' => ['color' => 'red', 'thickness' => 'medium'],
        ]);

    $data = $entry->getViewData();
    $tuesdayEvents = $data['timelineRows'][1]['events'];
    $wednesdayEvents = $data['timelineRows'][2]['events'];

    expect($data['timelineDisplayMode'])->toBe('week-by-day')
        ->and($data['timelinePeriod'])->toBe('week')
        ->and(count($data['timelineRows']))->toBe(7)
        ->and(array_column($data['timelineTicks'], 'label'))->toBe([
            '00:00', '02:00', '04:00', '06:00', '08:00', '10:00',
            '12:00', '14:00', '16:00', '18:00', '20:00', '22:00',
        ])
        ->and($tuesdayEvents[0]['startLabel'])->toBe('22:30')
        ->and($tuesdayEvents[0]['endLabel'])->toBe('00:00')
        ->and(round($tuesdayEvents[0]['left'], 4))->toBe(93.75)
        ->and(round($tuesdayEvents[0]['width'], 4))->toBe(6.25)
        ->and($wednesdayEvents[0]['startLabel'])->toBe('00:00')
        ->and($wednesdayEvents[0]['endLabel'])->toBe('00:30')
        ->and(round($wednesdayEvents[0]['width'], 4))->toBe(round(30 / (24 * 60) * 100, 4))
        ->and($wednesdayEvents[0]['subevents'][0]['startLabel'])->toBe('00:00')
        ->and($wednesdayEvents[0]['subevents'][0]['endLabel'])->toBe('00:30')
        ->and($wednesdayEvents[0]['subevents'][0]['relativeLeft'])->toBe(0)
        ->and($wednesdayEvents[0]['subevents'][0]['relativeWidth'])->toBe(100)
        ->and($wednesdayEvents[1]['startLabel'])->toBe('09:15')
        ->and(round($wednesdayEvents[1]['left'], 4))->toBe(round((9 * 60 + 15) / (24 * 60) * 100, 4));
});

it('requires a week period when displaying one row per day', function () {
    TimelineEntry::make('schedule')
        ->period('month', '2026-03-01')
        ->weekByDay()
        ->state([])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'Timeline week-by-day mode requires the week period.');

it('truncates week-by-day PDF event text to the width of its event', function () {
    $label = str_repeat('Libellé activité ', 8);
    $description = str_repeat('Description détaillée ', 8);
    $comment = str_repeat('Commentaire de suivi ', 8);
    $entry = TimelineEntry::make('schedule')
        ->period('week', '2026-03-16')
        ->weekByDay()
        ->commentLabels(['Planning', 'Responsable', 'Compte rendu'])
        ->state([
            [
                'label' => 'Équipage',
                'events' => [
                    [
                        'start' => '2026-03-16 08:15',
                        'end' => '2026-03-16 09:00',
                        'label' => $label,
                        'description' => $description,
                        'comments' => [$comment],
                    ],
                    [
                        'start' => '2026-03-16 09:01',
                        'end' => '2026-03-16 09:15',
                        'label' => 'Deuxième activité',
                        'description' => 'Description distincte',
                    ],
                ],
            ],
        ]);

    $data = $entry->getViewData();
    $html = view('filament.infolists.components.timeline-entry-pdf', $data)->render();

    $events = $data['timelineRows'][0]['events'];
    $eventTextLimit = max(1, (int) floor($events[0]['width'] * 2));
    $limitedLabel = \Illuminate\Support\Str::limit($label, $eventTextLimit);
    $limitedDescription = \Illuminate\Support\Str::limit($description, $eventTextLimit);
    $limitedComment = \Illuminate\Support\Str::limit('Planning : ' . $comment, $eventTextLimit);

    expect($events[0]['lane'])->toBe($events[1]['lane']);

    expect($html)
        ->toContain('class="event-label week-day-text"')
        ->toContain('class="event-description week-day-text"')
        ->toContain($limitedLabel)
        ->toContain($limitedDescription)
        ->toContain($limitedComment);

    expect($html)
        ->not->toContain($label)
        ->not->toContain($description)
        ->not->toContain('Planning : ' . $comment)
        ->not->toContain('week-day-event-details');
});

it('places PDF subevent bars below an event description', function () {
    $entry = TimelineEntry::make('schedule')
        ->period('month', '2026-03-01')
        ->subeventStyles([
            'diagnostic' => ['color' => 'amber', 'thickness' => 'small'],
        ])
        ->state([
            [
                'label' => 'Maintenance',
                'events' => [
                    [
                        'start' => '2026-03-03',
                        'end' => '2026-03-12',
                        'label' => 'Maintenance préventive',
                        'description' => 'Contrôle des équipements',
                        'subevents' => [
                            [
                                'start' => '2026-03-03',
                                'end' => '2026-03-05',
                                'type' => 'diagnostic',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

    $html = view('filament.infolists.components.timeline-entry-pdf', $entry->getViewData())->render();

    expect($html)
        ->toContain('Contrôle des équipements')
        ->toContain('top: 36px; height: 3px');
});

it('provides previous and next dates one configured period apart', function (string $period, int | string $previous, int | string $next) {
    $livewire = new class extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
    {
        use \Filament\Schemas\Concerns\InteractsWithSchemas;

        public string $date = '2026-03-15';
    };

    $entry = TimelineEntry::make('schedule')
        ->period($period, '2026-03-15')
        ->periodStatePath('date')
        ->state([]);
    $entry->container(Schema::make($livewire));

    $navigation = $entry->getViewData()['timelineNavigation'];

    expect($navigation['previousDate'])->toBe($previous)
        ->and($navigation['nextDate'])->toBe($next);
})->with([
    'day' => ['day', '2026-03-14', '2026-03-16'],
    'week' => ['week', '2026-03-02', '2026-03-16'],
    'month' => ['month', '2026-02-01', '2026-04-01'],
    'year' => ['year', 2025, 2027],
]);

it('allows only the developer-configured period options', function () {
    $livewire = new class extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
    {
        use \Filament\Schemas\Concerns\InteractsWithSchemas;

        public string $date = '2026-03-15';

        public string $period = 'week';
    };

    $entry = TimelineEntry::make('schedule')
        ->period('week', '2026-03-15')
        ->periodStatePath('date')
        ->periodOptions(['month', 'week'], 'period')
        ->state([]);
    $entry->container(Schema::make($livewire));

    $weekViewData = $entry->getViewData();
    $livewire->period = 'month';
    $monthViewData = $entry->getViewData();

    expect($weekViewData['timelinePeriodOptions']['options'])->toBe(['week', 'month'])
        ->and($weekViewData['timelinePeriodOptions']['current'])->toBe('week')
        ->and($monthViewData['timelinePeriod'])->toBe('month')
        ->and($monthViewData['timelineHeading'])->toBe('mars 2026');
});

it('orders available periods from smallest to largest', function () {
    $livewire = new class extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
    {
        use \Filament\Schemas\Concerns\InteractsWithSchemas;

        public string $period = 'year';
    };

    $entry = TimelineEntry::make('schedule')
        ->year(2025)
        ->periodOptions(['year', 'month', 'day', 'week'], 'period')
        ->state([]);
    $entry->container(Schema::make($livewire));

    expect($entry->getViewData()['timelinePeriodOptions']['options'])->toBe(['day', 'week', 'month', 'year']);
});

it('uses an integer year as the anchor when switching to month period', function () {
    $livewire = new class extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
    {
        use \Filament\Schemas\Concerns\InteractsWithSchemas;

        public int | string | null $date = null;

        public string $period = 'year';
    };

    $entry = TimelineEntry::make('schedule')
        ->year(2026)
        ->periodStatePath('date')
        ->periodOptions(['year', 'month'], 'period')
        ->state([]);
    $entry->container(Schema::make($livewire));

    expect($entry->getViewData()['timelineHeading'])->toBe('2026');

    $livewire->period = 'month';

    expect($entry->getViewData()['timelineHeading'])->toBe('janvier 2026');
});

it('rejects invalid period options', function (array $periods) {
    $livewire = new class extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
    {
        use \Filament\Schemas\Concerns\InteractsWithSchemas;
    };

    $entry = TimelineEntry::make('schedule')
        ->year(2025)
        ->periodOptions($periods, 'period')
        ->state([]);
    $entry->container(Schema::make($livewire));

    $entry->getViewData();
})->with([
    'empty options' => [[]],
    'unsupported period' => [['day', 'hour']],
    'duplicate period' => [['week', 'week']],
    'missing initial period' => [['month']],
])->throws(\InvalidArgumentException::class);

it('positions overlapping subevents on separate lines below their parent bar', function () {
    $entry = TimelineEntry::make('schedule')
        ->year(2025)
        ->subeventStyles([
            'inspection' => ['color' => 'green', 'thickness' => 'small'],
            'tests' => ['color' => 'purple', 'thickness' => 'medium'],
        ])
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
                                'type' => 'inspection',
                            ],
                            [
                                'start' => '2025-03-08',
                                'end' => '2025-03-15',
                                'type' => 'tests',
                            ],
                            [
                                'start' => '2025-03-15',
                                'end' => '2025-03-20',
                                'type' => 'inspection',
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

    expect(count($event['subevents']))->toBe(3)
        ->and($event['subevents'][0]['left'])->toBeGreaterThan($event['left'])
        ->and($event['subevents'][1]['left'])->toBeGreaterThan($event['subevents'][0]['left'])
        ->and($event['subevents'][0]['relativeLeft'])->toBeGreaterThan(0)
        ->and($event['subevents'][0]['relativeWidth'])->toBeGreaterThan(0)
        ->and($event['subevents'][0]['lane'])->toBe(0)
        ->and($event['subevents'][0]['type'])->toBe('inspection')
        ->and($event['subevents'][0]['color'])->toBe('#22c55e')
        ->and($event['subevents'][0]['thickness'])->toBe('3px')
        ->and($event['subevents'][1]['lane'])->toBe(1)
        ->and($event['subevents'][1]['type'])->toBe('tests')
        ->and($event['subevents'][1]['color'])->toBe('#7e22ce')
        ->and($event['subevents'][1]['thickness'])->toBe('6px')
        ->and($event['subevents'][2]['lane'])->toBe(0)
        ->and($event['commentsOffset'])->toBe(28)
        ->and($event['lane'])->toBe(0)
        ->and($html)->toContain('fi-timeline-subevent-bar', 'top: calc(100% + 4px + 14px)', '--fi-timeline-subevent-thickness: 3px', 'white-space: nowrap')
        ->and($html)->not->toContain('fi-timeline-subevent-label', 'Inspection', 'Essais');
});

it('positions comments immediately below the last subevent lane', function () {
    $event = TimelineEntry::make('schedule')
        ->year(2025)
        ->subeventStyles([
            'small' => ['color' => 'green', 'thickness' => 'small'],
            'large' => ['color' => 'purple', 'thickness' => 'large'],
        ])
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2025-03-01',
                        'end' => '2025-03-31',
                        'label' => 'Activité',
                        'comments' => ['Commentaire'],
                        'subevents' => [
                            [
                                'start' => '2025-03-05',
                                'end' => '2025-03-20',
                                'type' => 'small',
                            ],
                            [
                                'start' => '2025-03-10',
                                'end' => '2025-03-15',
                                'type' => 'large',
                            ],
                        ],
                    ],
                ],
            ],
        ])
        ->getViewData()['timelineRows'][0]['events'][0];

    expect($event['commentsOffset'])->toBe(32);
});

it('displays three event comments using timeline-wide colors', function () {
    $entry = TimelineEntry::make('schedule')
        ->year(2025)
        ->commentColors(['red', 'green', 'purple'])
        ->commentLabels(['Planning', 'Responsable', 'Compte rendu'])
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2025-03-01',
                        'end' => '2025-03-10',
                        'label' => 'Activité',
                        'comments' => ['Commentaire un', 'Commentaire deux', 'Commentaire trois'],
                    ],
                ],
            ],
        ]);

    $event = $entry->getViewData()['timelineRows'][0]['events'][0];

    expect(count($event['comments']))->toBe(3)
        ->and(array_column($event['comments'], 'label'))->toBe(['Planning', 'Responsable', 'Compte rendu'])
        ->and(array_column($event['comments'], 'text'))->toBe(['Commentaire un', 'Commentaire deux', 'Commentaire trois'])
        ->and(array_column($event['comments'], 'color'))->toBe(['#ef4444', '#22c55e', '#7e22ce']);
});

it('requires exactly three non-empty comment labels', function (array $labels) {
    TimelineEntry::make('schedule')
        ->year(2025)
        ->commentLabels($labels)
        ->state([])
        ->getViewData();
})->with([
    'too few labels' => [['Prévision', 'Action']],
    'empty label' => [['Prévision', '', 'Bilan']],
    'associative labels' => [['first' => 'Prévision', 'second' => 'Action', 'third' => 'Bilan']],
])->throws(\InvalidArgumentException::class, 'A timeline must define exactly three non-empty comment labels.');

it('keeps three comment rows when an event supplies fewer comments', function () {
    $event = TimelineEntry::make('schedule')
        ->year(2025)
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2025-03-01',
                        'end' => '2025-03-10',
                        'label' => 'Activité',
                        'comments' => ['Seul commentaire'],
                    ],
                ],
            ],
        ])
        ->getViewData()['timelineRows'][0]['events'][0];

    expect(count($event['comments']))->toBe(3)
        ->and(array_column($event['comments'], 'text'))->toBe(['Seul commentaire', '', ''])
        ->and(array_column($event['comments'], 'color'))->toBe(['#ef4444', '#22c55e', '#7e22ce']);
});

it('leaves space below the third comment before the row separator', function () {
    $row = TimelineEntry::make('schedule')
        ->year(2025)
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2025-03-01',
                        'end' => '2025-03-10',
                        'label' => 'Activité',
                        'comments' => ['Premier', 'Deuxième', 'Troisième'],
                    ],
                ],
            ],
        ])
        ->getViewData()['timelineRows'][0];

    expect($row['laneHeight'])->toBe(102)
        ->and($row['height'])->toBe(102);
});

it('rejects subevents without a developer-defined type', function () {
    TimelineEntry::make('schedule')
        ->year(2025)
        ->subeventStyles([
            'briefing' => ['color' => 'green', 'thickness' => 'small'],
        ])
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2025-03-01',
                        'end' => '2025-03-10',
                        'label' => 'Activité',
                        'subevents' => [
                            ['start' => '2025-03-02', 'end' => '2025-03-03'],
                        ],
                    ],
                ],
            ],
        ])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'Each timeline subevent must have a type.');

it('rejects labels on subevents', function () {
    TimelineEntry::make('schedule')
        ->year(2025)
        ->subeventStyles([
            'briefing' => ['color' => 'green', 'thickness' => 'small'],
        ])
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2025-03-01',
                        'end' => '2025-03-10',
                        'label' => 'Activité',
                        'subevents' => [
                            [
                                'start' => '2025-03-02',
                                'end' => '2025-03-03',
                                'type' => 'briefing',
                                'label' => 'Libellé interdit',
                            ],
                        ],
                    ],
                ],
            ],
        ])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'Timeline subevents cannot have a label.');

it('requires a global style for each subevent type', function () {
    TimelineEntry::make('schedule')
        ->year(2025)
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2025-03-01',
                        'end' => '2025-03-10',
                        'label' => 'Activité',
                        'subevents' => [
                            [
                                'start' => '2025-03-02',
                                'end' => '2025-03-03',
                                'type' => 'briefing',
                            ],
                        ],
                    ],
                ],
            ],
        ])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'Timeline subevent type [briefing] has no global style configured.');

it('validates the type of subevents outside the visible period', function () {
    TimelineEntry::make('schedule')
        ->year(2025)
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2024-01-01',
                        'end' => '2026-01-01',
                        'label' => 'Activité longue',
                        'subevents' => [
                            [
                                'start' => '2024-03-02',
                                'end' => '2024-03-03',
                            ],
                        ],
                    ],
                ],
            ],
        ])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'Each timeline subevent must have a type.');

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
                                'type' => 'briefing',
                            ],
                        ],
                    ],
                ],
            ],
        ])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'Timeline subevents must fall within their parent event.');

it('rejects timelines that do not define exactly three comment colors', function () {
    TimelineEntry::make('schedule')
        ->year(2025)
        ->commentColors(['red', 'green'])
        ->state([])
        ->getViewData();
})->throws(\InvalidArgumentException::class, 'A timeline must define exactly three comment colors.');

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
