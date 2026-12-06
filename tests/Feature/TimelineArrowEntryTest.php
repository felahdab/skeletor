<?php

use App\Filament\Infolists\Components\TimelineArrowEntry;

it('positions arrow events to the minute and displays up to two comments', function () {
    $data = TimelineArrowEntry::make('schedule')
        ->period('day', '2026-03-15')
        ->commentColors(['red', 'green'])
        ->commentLabels(['Responsable', 'Compte rendu'])
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2026-03-15 08:15',
                        'end' => '2026-03-15 09:00',
                        'label' => 'Briefing',
                        'color' => 'cyan',
                        'comments' => ['Officier de quart', 'Briefing terminé'],
                    ],
                    [
                        'start' => '2026-03-15 08:30',
                        'end' => '2026-03-15 09:15',
                        'label' => 'Exercice',
                        'color' => 'red',
                    ],
                ],
            ],
        ])
        ->getViewData();

    $events = $data['timelineRows'][0]['events'];

    expect($data['timelinePeriod'])->toBe('day')
        ->and($data['timelineHeading'])->toBe('dimanche 15 mars 2026')
        ->and(count($data['timelineTicks']))->toBe(12)
        ->and($events)->toHaveCount(2)
        ->and($events[0]['startLabel'])->toBe('08:15')
        ->and($events[0]['endLabel'])->toBe('09:00')
        ->and(round($events[0]['left'], 4))->toBe(round((8 * 60 + 15) / (24 * 60) * 100, 4))
        ->and(round($events[0]['width'], 4))->toBe(round(45 / (24 * 60) * 100, 4))
        ->and($events[0]['color'])->toBe('cyan')
        ->and($events[0]['comments'])->toHaveCount(2)
        ->and($events[0]['comments'][0]['label'])->toBe('Responsable')
        ->and($events[0]['comments'][1]['text'])->toBe('Briefing terminé')
        ->and($events[1]['lane'])->toBe(1)
        ->and($data['timelineRows'][0]['height'])->toBe(184);
});

it('clips arrow events to the visible period and ignores events outside it', function () {
    $data = TimelineArrowEntry::make('schedule')
        ->period('week', '2026-03-16')
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2026-03-15',
                        'end' => '2026-03-17',
                        'label' => 'Période traversante',
                    ],
                    [
                        'start' => '2026-03-23',
                        'end' => '2026-03-24',
                        'label' => 'Hors période',
                    ],
                ],
            ],
        ])
        ->getViewData();

    expect($data['timelineRows'][0]['events'])->toHaveCount(1)
        ->and($data['timelineRows'][0]['events'][0]['startLabel'])->toBe('16/03')
        ->and($data['timelineRows'][0]['events'][0]['endLabel'])->toBe('17/03');
});

it('rejects arrow events with more than two comments', function () {
    TimelineArrowEntry::make('schedule')
        ->period('day', '2026-03-15')
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2026-03-15 08:00',
                        'end' => '2026-03-15 09:00',
                        'label' => 'Briefing',
                        'comments' => ['Un', 'Deux', 'Trois'],
                    ],
                ],
            ],
        ])
        ->getViewData();
})->throws(InvalidArgumentException::class, 'Arrow events may have up to two comments.');

it('rejects arrow events without a positive duration', function () {
    TimelineArrowEntry::make('schedule')
        ->period('day', '2026-03-15')
        ->state([
            [
                'label' => 'Équipe',
                'events' => [
                    [
                        'start' => '2026-03-15 08:00',
                        'end' => '2026-03-15 08:00',
                        'label' => 'Briefing',
                    ],
                ],
            ],
        ])
        ->getViewData();
})->throws(InvalidArgumentException::class, 'An arrow event must end after it starts.');

it('preserves named and hexadecimal arrow event colors in the PDF view', function (string $color, string $expectedColor) {
    $data = TimelineArrowEntry::make('schedule')
        ->period('day', '2026-03-15')
        ->state([[
            'label' => 'Équipe',
            'events' => [[
                'start' => '2026-03-15 08:00',
                'end' => '2026-03-15 09:00',
                'label' => 'Briefing',
                'color' => $color,
            ]],
        ]])
        ->getViewData();

    expect($data['timelineRows'][0]['events'][0]['color'])->toBe($color)
        ->and($data['timelineColors'][$color])->toBe($expectedColor)
        ->and(view('filament.infolists.components.timeline-arrow-entry-pdf', $data)->render())
        ->toContain("background-color: {$expectedColor};")
        ->toContain("border-right-color: {$expectedColor};")
        ->toContain("border-left-color: {$expectedColor};");
})->with([
    ['cyan', '#06b6d4'],
    ['#aBc', '#aBc'],
    ['#abcd', '#abcd'],
    ['#123456', '#123456'],
    ['#12345678', '#12345678'],
]);

it('rejects malformed arrow event colors', function (mixed $color) {
    TimelineArrowEntry::make('schedule')
        ->period('day', '2026-03-15')
        ->state([[
            'label' => 'Équipe',
            'events' => [[
                'start' => '2026-03-15 08:00',
                'end' => '2026-03-15 09:00',
                'label' => 'Briefing',
                'color' => $color,
            ]],
        ]])
        ->getViewData();
})->with(['#12345', '#xyz', '#123456; background: red', '', 123])
    ->throws(InvalidArgumentException::class, 'Arrow event color is not supported.');
