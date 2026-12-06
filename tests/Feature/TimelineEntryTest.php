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

    expect($data['timelineYear'])->toBe(2024)
        ->and(count($data['timelineMonths']))->toBe(12)
        ->and(array_column($events, 'label'))->toBe(['Mars', 'Jalon', 'Essais', 'Passage'])
        ->and($events[0]['left'])->toBeGreaterThan(15)
        ->and($events[0]['left'])->toBeLessThan(17)
        ->and($passage['width'])->toBeGreaterThan(0)
        ->and($passage['width'])->toBeLessThan(1)
        ->and($html)->toContain('Passage', 'T1', 'fi-timeline-bar', 'fi-timeline-milestone', 'fi-timeline-note', 'À la mer');
});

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
