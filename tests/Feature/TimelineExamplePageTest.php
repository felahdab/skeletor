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
        ->assertSee('selon les procédures de sécurité du bord')
        ->assertSee('Exporter en PDF')
        ->assertSee('08:00')
        ->assertSee('10:00')
        ->assertSee('13:00')
        ->assertSee('13:15')
        ->assertSeeHtml('fi-timeline-period-day')
        ->assertSeeHtml('fi-timeline-period-week')
        ->assertSeeHtml('fi-timeline-period-month')
        ->assertSeeHtml('fi-timeline-mode-week-by-day')
        ->assertSeeHtml('fi-timeline-subevent-bar')
        ->assertSeeHtml('--fi-timeline-subevent-thickness: 3px')
        ->assertSeeHtml('--fi-timeline-event-color: #22c55e')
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
