<?php

use App\Filament\Pages\TimelineExample;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('renders a discoverable page demonstrating the timeline component', function () {
    $admin = User::factory()->create(['admin' => true]);

    Livewire::actingAs($admin)
        ->test(TimelineExample::class)
        ->assertSuccessful()
        ->assertSee('Marine nationale — navire A')
        ->assertSee('Disponibilité opérationnelle')
        ->assertSee('Essais à la mer')
        ->assertSee('Jalon contractuel : lancement des travaux.')
        ->assertSee('Planning')
        ->assertSee('Responsable')
        ->assertSee('Compte rendu')
        ->assertSee('Légende')
        ->assertSee('Types de commentaires')
        ->assertSee('Exemple générique d’événement')
        ->assertSee('study — 3px')
        ->assertSee('Coordination avec les équipes embarquées.')
        ->assertSee('Compte rendu transmis après les essais.')
        ->assertSee('Chef d’exercice : officier de quart.')
        ->assertSee('Remplacement des équipements')
        ->assertSee('Maintien en condition opérationnelle')
        ->assertSee('Activités réalisées à bord')
        ->assertSee('Exercice sécurité')
        ->assertSee('Briefing manœuvre')
        ->assertSee('Séance de tir')
        ->assertSee('Planning hebdomadaire')
        ->assertSee('Planning hebdomadaire détaillé par jour')
        ->assertSee('Préparation opérationnelle')
        ->assertSee('Essais des équipements')
        ->assertSee('Suivi mensuel')
        ->assertSee('Maintenance préventive')
        ->assertSee('Campagne d’essais')
        ->assertSee('Chronologie avec flèches')
        ->assertSee('Préparation de la manœuvre')
        ->assertSee('Officier de quart')
        ->assertSee('selon les procédures de sécurité du bord')
        ->assertSee('Exporter en PDF')
        ->assertSee('Exporter en Excel')
        ->assertSee('08:00')
        ->assertSee('10:00')
        ->assertSee('13:00')
        ->assertSee('13:15')
        ->assertSeeHtml('fi-timeline-period-day')
        ->assertSeeHtml('fi-timeline-period-week')
        ->assertSeeHtml('fi-timeline-period-month')
        ->assertSeeHtml('fi-arrow-timeline-arrow')
        ->assertSeeHtml('fi-arrow-timeline-head-left')
        ->assertSeeHtml('fi-arrow-timeline-head-right')
        ->assertSeeHtml('style="--fi-arrow-timeline-lane-height: 88px;"')
        ->assertSeeHtml('.fi-arrow-timeline-date { position: absolute; top: 23px;')
        ->assertSeeHtml('.fi-arrow-timeline-comments { position: absolute; top: 54px; left: 50%;')
        ->assertSeeHtml('transform: translateX(-50%); text-align: center; font-size: .7rem;')
        ->assertSeeHtml('fi-timeline-mode-week-by-day')
        ->assertSeeHtml('fi-timeline-subevent-bar')
        ->assertSeeHtml('--fi-timeline-subevent-thickness: 3px')
        ->assertSeeHtml('--fi-timeline-event-color: #22c55e')
        ->assertSeeHtml('.fi-timeline-event-label { padding-inline: .25rem; color: #1f2937;')
        ->assertSeeHtml('.dark .fi-timeline-event-label { color: #f9fafb; }')
        ->assertSeeHtml('.fi-timeline-bar-content { flex: none; overflow: visible; padding-inline: .25rem; color: #1f2937;')
        ->assertSeeHtml('.dark .fi-timeline-bar-content { color: #f9fafb; }')
        ->assertSeeHtml('.fi-timeline-description { position: absolute; top: 100%; left: 0; padding: .1rem .25rem; color: #1f2937;')
        ->assertSeeHtml('.dark .fi-timeline-description { color: #f9fafb; }')
        ->assertSeeHtml('fi-timeline-milestone')
        ->assertSeeHtml('fi-timeline-note');
});

it('exports the selected timeline period as a PDF', function () {
    $admin = User::factory()->create(['admin' => true]);

    Livewire::actingAs($admin)
        ->test(TimelineExample::class)
        ->set('planningYear', 2025)
        ->set('planningPeriod', 'month')
        ->callAction(TestAction::make('exportPdf')->schemaComponent('planning', 'content'))
        ->assertFileDownloaded('chronologie-janvier-2025.pdf', contentType: 'application/pdf');
});

it('exports the week-by-day timeline as a PDF', function () {
    $admin = User::factory()->create(['admin' => true]);

    Livewire::actingAs($admin)
        ->test(TimelineExample::class)
        ->set('detailedPlanningWeek', '2026-03-16')
        ->callAction(TestAction::make('exportPdf')->schemaComponent('planning_hebdomadaire_detaille', 'content'))
        ->assertFileDownloaded(contentType: 'application/pdf');
});

it('exports the arrow timeline as a PDF', function () {
    $admin = User::factory()->create(['admin' => true]);

    Livewire::actingAs($admin)
        ->test(TimelineExample::class)
        ->set('arrowTimelinePeriod', 'month')
        ->callAction(TestAction::make('exportPdf')->schemaComponent('chronologie_fleches', 'content'))
        ->assertFileDownloaded(contentType: 'application/pdf');
});

it('renders arrow timeline comments in its PDF view', function () {
    $html = view('filament.infolists.components.timeline-arrow-entry-pdf', [
        'timelineHeading' => 'Novembre 2026',
        'timelinePeriod' => 'month',
        'timelineTicks' => [],
        'timelineEventLaneHeight' => 88,
        'timelineColors' => ['cyan' => '#06b6d4'],
        'timelineRows' => [
            [
                'label' => 'Équipe de conduite',
                'height' => 88,
                'events' => [
                    [
                        'label' => 'Briefing manœuvre',
                        'startLabel' => '03/11',
                        'endLabel' => '08/11',
                        'left' => 10,
                        'width' => 20,
                        'lane' => 0,
                        'color' => 'cyan',
                        'comments' => [
                            ['label' => 'Responsable', 'text' => 'Officier de quart', 'color' => '#ef4444'],
                            ['label' => 'Compte rendu', 'text' => 'Briefing terminé', 'color' => '#22c55e'],
                        ],
                    ],
                ],
            ],
        ],
    ])->render();

    expect($html)
        ->toContain('Responsable')
        ->toContain('Officier de quart')
        ->toContain('Compte rendu')
        ->toContain('Briefing terminé')
        ->toContain('event-comments');
});

it('exports the selected timeline as a color-filled Excel workbook', function () {
    $admin = User::factory()->create(['admin' => true]);
    $year = now()->year;

    $test = Livewire::actingAs($admin)
        ->test(TimelineExample::class)
        ->set('planningYear', $year)
        ->callAction(TestAction::make('exportExcel')->schemaComponent('planning', 'content'))
        ->assertFileDownloaded(
            "chronologie-{$year}.xlsx",
            contentType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );

    $contents = base64_decode($test->effects['download']['content'], true);
    expect($contents)->not->toBeFalse();

    $temporaryFile = tempnam(sys_get_temp_dir(), 'timeline-xlsx-');
    file_put_contents($temporaryFile, $contents);

    try {
        $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($temporaryFile);
        $sheet = $workbook->getActiveSheet();

        expect($sheet->getCell('B1')->getValue())->toBe($year)
            ->and($sheet->getColumnDimension('B')->getWidth())->toBe(1.0)
            ->and($sheet->getCell('AP5')->getStyle()->getFill()->getStartColor()->getARGB())->toBe('FF06B6D4')
            ->and($sheet->getCell('AP5')->getValue())->toBe('AT1 — modernisation — Études et préparation des travaux')
            ->and($sheet->getCell('A5')->getValue())->toBeNull()
            ->and($sheet->getMergeCells())->toContain('B2:AF2');

        $workbook->disconnectWorksheets();
    } finally {
        unlink($temporaryFile);
    }
});

it('exports the week-by-day timeline with hourly columns and colored activities', function () {
    $admin = User::factory()->create(['admin' => true]);
    $weekStart = now()->startOfWeek()->toDateString();

    $test = Livewire::actingAs($admin)
        ->test(TimelineExample::class)
        ->set('detailedPlanningWeek', $weekStart)
        ->callAction(TestAction::make('exportExcel')->schemaComponent('planning_hebdomadaire_detaille', 'content'))
        ->assertFileDownloaded(contentType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $contents = base64_decode($test->effects['download']['content'], true);
    expect($contents)->not->toBeFalse();

    $temporaryFile = tempnam(sys_get_temp_dir(), 'timeline-xlsx-');
    file_put_contents($temporaryFile, $contents);

    try {
        $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($temporaryFile);
        $sheet = $workbook->getActiveSheet();

        expect($sheet->getCell('B2')->getValue())->toBe('00:00')
            ->and($sheet->getColumnDimension('B')->getWidth())->toBe(1.5)
            ->and($sheet->getMergeCells())->toContain('B2:M2')
            ->and($sheet->getCell('CW4')->getStyle()->getFill()->getStartColor()->getARGB())->toBe('FF06B6D4')
            ->and($sheet->getCell('CW4')->getValue())->toBe('Briefing de quart — Consignes et situation opérationnelle')
            ->and($sheet->getCell('A4')->getValue())->toBeNull();

        $commentFoundInTimeline = false;

        foreach ($sheet->getCellCollection()->getCoordinates() as $coordinate) {
            if (str_contains((string) $sheet->getCell($coordinate)->getValue(), 'Exercice planifié.')) {
                $commentFoundInTimeline = preg_match('/^A\d+$/', $coordinate) !== 1;

                break;
            }
        }

        expect($commentFoundInTimeline)->toBeTrue();

        $workbook->disconnectWorksheets();
    } finally {
        unlink($temporaryFile);
    }
});

it('navigates the yearly and daily timelines by one period', function () {
    $admin = User::factory()->create(['admin' => true]);

    Livewire::actingAs($admin)
        ->test(TimelineExample::class)
        ->assertSee('Précédent')
        ->assertSee('Suivant')
        ->assertSee('Jour')
        ->assertSee('Semaine')
        ->assertSee('Mois')
        ->assertSee('Année')
        ->assertSeeHtml('$set(')
        ->assertDontSeeHtml('@js')
        ->set('planningYear', 2025)
        ->set('activityDate', '2026-03-15')
        ->set('weeklyPlanningDate', '2026-03-16')
        ->set('monthlyPlanningDate', '2026-03-15')
        ->set('weeklyPlanningPeriod', 'day')
        ->set('monthlyPlanningPeriod', 'year')
        ->assertSee('2025')
        ->assertSee('15 mars 2026')
        ->assertSee('lundi 16 mars 2026')
        ->assertSee('2026')
        ->assertSee('Précédent')
        ->assertSee('Suivant');
});
