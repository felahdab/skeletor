<?php

use App\Filament\Pages\TimelineExample;
use App\Models\User;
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
        ->assertSee('selon les procédures de sécurité du bord')
        ->assertSee('08:00')
        ->assertSee('10:00')
        ->assertSee('13:00')
        ->assertSee('13:15')
        ->assertSeeHtml('fi-timeline-period-day')
        ->assertSeeHtml('fi-timeline-subevent-bar')
        ->assertSeeHtml('--fi-timeline-subevent-thickness: 3px')
        ->assertSeeHtml('--fi-timeline-event-color: #22c55e')
        ->assertSeeHtml('fi-timeline-milestone')
        ->assertSeeHtml('fi-timeline-note');
});
