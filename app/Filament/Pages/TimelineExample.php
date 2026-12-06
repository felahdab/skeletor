<?php

namespace App\Filament\Pages;

use App\Filament\Infolists\Components\TimelineEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TimelineExample extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Exemple de chronologie';

    protected static ?string $title = 'Exemple de chronologie';

    protected static ?int $navigationSort = 90;

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Planification des travaux')
                    ->description('Exemple de périodes, de jalons et d’annotations sur plusieurs activités.')
                    ->schema([
                        TimelineEntry::make('planning')
                            ->year(now()->year)
                            ->state($this->getExampleRows()),
                    ]),
                Section::make('Activités réalisées à bord')
                    ->description('Exemple de chronologie des exercices, briefings et activités de l’équipage.')
                    ->schema([
                        TimelineEntry::make('activites_a_bord')
                            ->year(now()->year)
                            ->state($this->getAboardActivityRows()),
                    ]),
            ]);
    }

    /**
     * @return array<array{label: string, events: array<array<string, int|string>>}>
     */
    private function getExampleRows(): array
    {
        $year = now()->year;

        return [
            [
                'label' => 'Marine nationale — navire A',
                'events' => [
                    [
                        'start' => "{$year}-02-10",
                        'end' => "{$year}-04-20",
                        'label' => 'AT1 — modernisation',
                        'description' => 'Études et préparation des travaux',
                        'color' => 'cyan',
                    ],
                    [
                        'date' => "{$year}-02-01",
                        'type' => 'milestone',
                        'label' => 'A',
                        'color' => 'red',
                    ],
                    [
                        'date' => "{$year}-05-04",
                        'type' => 'milestone',
                        'label' => 'B',
                        'color' => 'amber',
                    ],
                    [
                        'start' => "{$year}-06-01",
                        'end' => "{$year}-08-15",
                        'label' => 'Disponibilité opérationnelle',
                        'color' => 'purple',
                    ],
                    [
                        'date' => "{$year}-09-07",
                        'type' => 'note',
                        'label' => 'Essais à la mer',
                        'description' => 'Validation de la configuration',
                        'color' => 'pink',
                    ],
                ],
            ],
            [
                'label' => 'Marine nationale — navire B',
                'events' => [
                    [
                        'start' => "{$year}-01-12",
                        'end' => "{$year}-02-12",
                        'label' => 'Arrêt technique',
                        'color' => 'pink',
                    ],
                    [
                        'start' => "{$year}-01-20",
                        'end' => "{$year}-03-05",
                        'label' => 'Remplacement des équipements',
                        'description' => 'Chantier réalisé en parallèle',
                        'color' => 'olive',
                    ],
                    [
                        'date' => "{$year}-03-09",
                        'type' => 'milestone',
                        'label' => 'Reprise',
                        'color' => 'green',
                    ],
                    [
                        'start' => "{$year}-10-05",
                        'end' => "{$year}-11-18",
                        'label' => 'Campagne de qualification',
                        'color' => 'blue',
                    ],
                ],
            ],
            [
                'label' => 'Soutien et logistique',
                'events' => [
                    [
                        'date' => "{$year}-01-05",
                        'type' => 'note',
                        'label' => 'Approvisionnement',
                        'description' => 'Commande des pièces de rechange',
                        'color' => 'green',
                    ],
                    [
                        'start' => "{$year}-03-15",
                        'end' => "{$year}-06-30",
                        'label' => 'Lot de rechanges',
                        'color' => 'blue',
                    ],
                    [
                        'date' => "{$year}-07-01",
                        'type' => 'milestone',
                        'label' => 'Livraison',
                        'color' => 'red',
                    ],
                    [
                        'start' => "{$year}-08-01",
                        'end' => "{$year}-12-15",
                        'label' => 'Maintien en condition opérationnelle',
                        'description' => 'Activité de soutien annuelle',
                        'color' => 'cyan',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<array{label: string, events: array<array<string, int|string>>}>
     */
    private function getAboardActivityRows(): array
    {
        $year = now()->year;

        return [
            [
                'label' => 'Équipe sécurité',
                'events' => [
                    [
                        'date' => "{$year}-02-12",
                        'type' => 'milestone',
                        'label' => 'Exercice sécurité',
                        'description' => 'Mise en situation et coordination de l’équipage',
                        'color' => 'red',
                    ],
                    [
                        'date' => "{$year}-06-18",
                        'type' => 'milestone',
                        'label' => 'Exercice sécurité',
                        'description' => 'Exercice périodique de l’équipage',
                        'color' => 'red',
                    ],
                    [
                        'date' => "{$year}-10-09",
                        'type' => 'milestone',
                        'label' => 'Exercice sécurité',
                        'description' => 'Entraînement et retour d’expérience',
                        'color' => 'red',
                    ],
                ],
            ],
            [
                'label' => 'Passerelle',
                'events' => [
                    [
                        'date' => "{$year}-03-04",
                        'type' => 'note',
                        'label' => 'Briefing manœuvre',
                        'description' => 'Préparation de la manœuvre et rappel des rôles',
                        'color' => 'blue',
                    ],
                    [
                        'date' => "{$year}-07-22",
                        'type' => 'note',
                        'label' => 'Briefing manœuvre',
                        'description' => 'Briefing de l’équipage avant appareillage',
                        'color' => 'blue',
                    ],
                    [
                        'date' => "{$year}-11-13",
                        'type' => 'note',
                        'label' => 'Briefing manœuvre',
                        'description' => 'Préparation et coordination de l’équipe passerelle',
                        'color' => 'blue',
                    ],
                ],
            ],
            [
                'label' => 'Plage arrière',
                'events' => [
                    [
                        'date' => "{$year}-04-16",
                        'type' => 'note',
                        'label' => 'Séance de tir',
                        'description' => 'Séance encadrée, selon les procédures de sécurité du bord',
                        'color' => 'amber',
                    ],
                    [
                        'date' => "{$year}-09-24",
                        'type' => 'note',
                        'label' => 'Séance de tir',
                        'description' => 'Entraînement planifié et encadré par l’équipage',
                        'color' => 'amber',
                    ],
                ],
            ],
        ];
    }
}
