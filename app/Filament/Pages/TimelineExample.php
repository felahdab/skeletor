<?php

namespace App\Filament\Pages;

use App\Filament\Infolists\Components\TimelineArrowEntry;
use App\Filament\Infolists\Components\TimelineEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

class TimelineExample extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Exemple de chronologie';

    protected static ?string $title = 'Exemple de chronologie';

    protected Width | string | null $maxContentWidth = Width::Full;

    protected static ?int $navigationSort = 90;

    public int | string | null $planningYear = null;

    public ?string $activityDate = null;

    public ?string $planningPeriod = null;

    public ?string $activityPeriod = null;

    public ?string $weeklyPlanningDate = null;

    public ?string $weeklyPlanningPeriod = null;

    public ?string $detailedPlanningWeek = null;

    public ?string $monthlyPlanningDate = null;

    public ?string $monthlyPlanningPeriod = null;

    public ?string $arrowTimelineDate = null;

    public ?string $arrowTimelinePeriod = null;

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Planification des travaux')
                    ->description('Exemple de périodes, de jalons et d’annotations sur plusieurs activités.')
                    ->schema([
                        TimelineEntry::make('planning')
                            ->year(now()->year)
                            ->periodStatePath('planningYear')
                            ->periodOptions(['year', 'month'], 'planningPeriod')
                            ->commentColors(['red', 'green', 'purple'])
                            ->commentLabels(['Planning', 'Responsable', 'Compte rendu'])
                            ->subeventStyles([
                                'study' => ['color' => 'green', 'thickness' => 'small'],
                                'work' => ['color' => 'purple', 'thickness' => 'medium'],
                                'test' => ['color' => 'blue', 'thickness' => 'small'],
                            ])
                            ->state($this->getExampleRows()),
                    ]),
                Section::make('Activités réalisées à bord')
                    ->description('Exemple à l’échelle de la journée : les horaires sont affichés à la minute près.')
                    ->schema([
                        TimelineEntry::make('activites_a_bord')
                            ->period('day', now())
                            ->periodStatePath('activityDate')
                            ->periodOptions(['day', 'week'], 'activityPeriod')
                            ->commentColors(['red', 'green', 'purple'])
                            ->commentLabels(['Planning', 'Responsable', 'Compte rendu'])
                            ->subeventStyles([
                                'briefing' => ['color' => 'green', 'thickness' => 'small'],
                                'exercise' => ['color' => 'red', 'thickness' => 'medium'],
                                'debriefing' => ['color' => 'purple', 'thickness' => 'small'],
                                'maneuver' => ['color' => 'blue', 'thickness' => 'medium'],
                                'shooting' => ['color' => 'amber', 'thickness' => 'large'],
                            ])
                            ->state($this->getAboardActivityRows()),
                    ]),
                Section::make('Planning hebdomadaire')
                    ->description('Exemple à l’échelle de la semaine, avec des activités réparties sur plusieurs jours.')
                    ->schema([
                        TimelineEntry::make('planning_hebdomadaire')
                            ->period('week', now())
                            ->periodStatePath('weeklyPlanningDate')
                            ->periodOptions(['week', 'day', 'month'], 'weeklyPlanningPeriod')
                            ->commentColors(['red', 'green', 'purple'])
                            ->commentLabels(['Priorité', 'Responsable', 'Suivi'])
                            ->subeventStyles([
                                'preparation' => ['color' => 'green', 'thickness' => 'small'],
                                'execution' => ['color' => 'blue', 'thickness' => 'large'],
                                'validation' => ['color' => 'purple', 'thickness' => 'small'],
                            ])
                            ->state($this->getWeeklyPlanningRows()),
                    ]),
                Section::make('Planning hebdomadaire détaillé par jour')
                    ->description('Une ligne par jour de la semaine sélectionnée, avec les activités positionnées à la minute sur un axe de 24 heures.')
                    ->schema([
                        TimelineEntry::make('planning_hebdomadaire_detaille')
                            ->period('week', now())
                            ->periodStatePath('detailedPlanningWeek')
                            ->weekByDay()
                            ->commentColors(['red', 'green', 'purple'])
                            ->commentLabels(['Priorité', 'Responsable', 'Suivi'])
                            ->subeventStyles([
                                'briefing' => ['color' => 'green', 'thickness' => 'small'],
                                'exercise' => ['color' => 'red', 'thickness' => 'medium'],
                                'watch' => ['color' => 'blue', 'thickness' => 'small'],
                            ])
                            ->state($this->getWeeklyDailyActivityRows()),
                    ]),
                Section::make('Suivi mensuel')
                    ->description('Exemple à l’échelle du mois, pour visualiser des activités et jalons de longue durée.')
                    ->schema([
                        TimelineEntry::make('suivi_mensuel')
                            ->period('month', now())
                            ->periodStatePath('monthlyPlanningDate')
                            ->periodOptions(['month', 'week', 'year'], 'monthlyPlanningPeriod')
                            ->commentColors(['red', 'green', 'purple'])
                            ->commentLabels(['Priorité', 'Responsable', 'Suivi'])
                            ->subeventStyles([
                                'diagnostic' => ['color' => 'amber', 'thickness' => 'small'],
                                'intervention' => ['color' => 'blue', 'thickness' => 'medium'],
                                'verification' => ['color' => 'green', 'thickness' => 'small'],
                            ])
                            ->state($this->getMonthlyPlanningRows()),
                    ]),
                Section::make('Chronologie avec flèches')
                    ->description('Les périodes d’activité sont représentées par des flèches à deux pointes, avec jusqu’à deux commentaires.')
                    ->schema([
                        TimelineArrowEntry::make('chronologie_fleches')
                            ->period('month', now())
                            ->periodStatePath('arrowTimelineDate')
                            ->periodOptions(['month', 'year'], 'arrowTimelinePeriod')
                            ->commentColors(['red', 'green'])
                            ->commentLabels(['Responsable', 'Compte rendu'])
                            ->state($this->getArrowTimelineRows()),
                    ]),
            ]);
    }

    /**
     * @return array<array{label: string, events: array<array<string, int|string|array>>}>
     */
    private function getWeeklyPlanningRows(): array
    {
        $weekStart = Carbon::parse($this->weeklyPlanningDate ?? now())->startOfWeek();

        return [
            [
                'label' => 'Équipe technique',
                'events' => [
                    [
                        'start' => $weekStart->copy()->addDay()->toDateString(),
                        'end' => $weekStart->copy()->addDays(2)->toDateString(),
                        'label' => 'Préparation opérationnelle',
                        'color' => 'cyan',
                        'comments' => ['Priorité haute', 'Chef d’équipe', 'Matériel vérifié'],
                        'subevents' => [
                            [
                                'start' => $weekStart->copy()->addDay()->toDateString(),
                                'end' => $weekStart->copy()->addDay()->toDateString(),
                                'type' => 'preparation',
                            ],
                            [
                                'start' => $weekStart->copy()->addDays(2)->toDateString(),
                                'end' => $weekStart->copy()->addDays(2)->toDateString(),
                                'type' => 'validation',
                            ],
                        ],
                    ],
                    [
                        'start' => $weekStart->copy()->addDays(3)->toDateString(),
                        'end' => $weekStart->copy()->addDays(4)->toDateString(),
                        'label' => 'Essais des équipements',
                        'color' => 'blue',
                        'subevents' => [
                            [
                                'start' => $weekStart->copy()->addDays(3)->toDateString(),
                                'end' => $weekStart->copy()->addDays(4)->toDateString(),
                                'type' => 'execution',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'label' => 'Coordination',
                'events' => [
                    [
                        'date' => $weekStart->copy()->addDay()->toDateString(),
                        'type' => 'milestone',
                        'label' => 'Lancement',
                        'color' => 'red',
                    ],
                    [
                        'date' => $weekStart->copy()->addDays(5)->toDateString(),
                        'type' => 'note',
                        'label' => 'Bilan de fin de semaine',
                        'color' => 'purple',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<array{label: string, events: array<array<string, int|string|array>>}>
     */
    private function getWeeklyDailyActivityRows(): array
    {
        $weekStart = Carbon::parse($this->detailedPlanningWeek ?? now())->startOfWeek();
        $monday = $weekStart->toDateString();
        $tuesday = $weekStart->copy()->addDay()->toDateString();
        $wednesday = $weekStart->copy()->addDays(2)->toDateString();
        $thursday = $weekStart->copy()->addDays(3)->toDateString();

        return [
            [
                'label' => 'Activités du bord',
                'events' => [
                    [
                        'start' => "{$monday} 08:15",
                        'end' => "{$monday} 09:00",
                        'label' => 'Briefing de quart',
                        'description' => 'Consignes et situation opérationnelle',
                        'color' => 'cyan',
                        'subevents' => [
                            [
                                'start' => "{$monday} 08:15",
                                'end' => "{$monday} 08:30",
                                'type' => 'briefing',
                            ],
                        ],
                    ],
                    [
                        'start' => "{$monday} 10:00",
                        'end' => "{$monday} 10:30",
                        'label' => 'HLM',
                        'description' => '',
                        'color' => 'red',
                        'subevents' => [
                        ],
                    ],
                    [
                        'start' => "{$monday} 14:00",
                        'end' => "{$monday} 16:30",
                        'label' => '',
                        'description' => 'ADEX 431',
                        'color' => 'cyan',
                        'subevents' => [
                            ],
                    ],
                    [
                        'start' => "{$tuesday} 22:30",
                        'end' => "{$wednesday} 00:30",
                        'label' => 'Exercice sécurité de nuit',
                        'description' => 'Exercice avec relève de quart après minuit',
                        'color' => 'red',
                        'comments' => [
                            'Exercice planifié.',
                            'Responsable : officier de quart.',
                            'Compte rendu à transmettre.',
                        ],
                        'subevents' => [
                            [
                                'start' => "{$tuesday} 22:30",
                                'end' => "{$tuesday} 23:00",
                                'type' => 'briefing',
                            ],
                            [
                                'start' => "{$tuesday} 23:00",
                                'end' => "{$wednesday} 00:30",
                                'type' => 'exercise',
                            ],
                        ],
                    ],
                    [
                        'start' => "{$thursday} 14:15",
                        'end' => "{$thursday} 15:00",
                        'label' => 'Manœuvre',
                        'description' => 'Briefing et exécution de la manœuvre',
                        'color' => 'blue',
                        'subevents' => [
                            [
                                'start' => "{$thursday} 14:15",
                                'end' => "{$thursday} 14:30",
                                'type' => 'briefing',
                            ],
                            [
                                'start' => "{$thursday} 14:30",
                                'end' => "{$thursday} 15:00",
                                'type' => 'watch',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<array{label: string, events: array<array<string, int|string|array>>}>
     */
    private function getMonthlyPlanningRows(): array
    {
        $monthStart = Carbon::parse($this->monthlyPlanningDate ?? now())->startOfMonth();

        return [
            [
                'label' => 'Maintenance',
                'events' => [
                    [
                        'start' => $monthStart->copy()->addDays(2)->toDateString(),
                        'end' => $monthStart->copy()->addDays(11)->toDateString(),
                        'label' => 'Maintenance préventive',
                        'description' => 'Contrôle et remise à niveau des équipements',
                        'color' => 'amber',
                        'comments' => ['Priorité moyenne', 'Atelier maintenance', 'Rapport attendu'],
                        'subevents' => [
                            [
                                'start' => $monthStart->copy()->addDays(2)->toDateString(),
                                'end' => $monthStart->copy()->addDays(4)->toDateString(),
                                'type' => 'diagnostic',
                            ],
                            [
                                'start' => $monthStart->copy()->addDays(5)->toDateString(),
                                'end' => $monthStart->copy()->addDays(9)->toDateString(),
                                'type' => 'intervention',
                            ],
                            [
                                'start' => $monthStart->copy()->addDays(10)->toDateString(),
                                'end' => $monthStart->copy()->addDays(11)->toDateString(),
                                'type' => 'verification',
                            ],
                        ],
                    ],
                    [
                        'start' => $monthStart->copy()->addDays(15)->toDateString(),
                        'end' => $monthStart->copy()->addDays(24)->toDateString(),
                        'label' => 'Campagne d’essais',
                        'color' => 'blue',
                    ],
                ],
            ],
            [
                'label' => 'Jalons',
                'events' => [
                    [
                        'date' => $monthStart->copy()->addDays(1)->toDateString(),
                        'type' => 'milestone',
                        'label' => 'Début du mois',
                        'color' => 'green',
                    ],
                    [
                        'date' => $monthStart->copy()->addDays(27)->toDateString(),
                        'type' => 'milestone',
                        'label' => 'Revue mensuelle',
                        'color' => 'purple',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<array{label: string, events: array<array<string, int|string|array>>}>
     */
    private function getArrowTimelineRows(): array
    {
        $weekStart = now()->startOfMonth();

        return [
            [
                'label' => 'Équipe de conduite',
                'events' => [
                    [
                        'start' => $weekStart->copy()->addDay(2)->setTime(8, 0)->toDateTimeString(),
                        'end' => $weekStart->copy()->addDay(6)->setTime(10, 30)->toDateTimeString(),
                        'label' => 'Préparation de la manœuvre',
                        'color' => 'cyan',
                        'comments' => ['Officier de quart', 'Briefing terminé'],
                    ],
                    [
                        'start' => $weekStart->copy()->addDays(8)->setTime(13, 0)->toDateTimeString(),
                        'end' => $weekStart->copy()->addDays(14)->setTime(15, 0)->toDateTimeString(),
                        'label' => 'Exercice sécurité',
                        'color' => 'red',
                        'comments' => ['Équipe de sécurité', 'Exercice validé'],
                    ],
                    [
                        'start' => $weekStart->copy()->addDays(9)->setTime(9, 15)->toDateTimeString(),
                        'end' => $weekStart->copy()->addDays(20)->setTime(11, 0)->toDateTimeString(),
                        'label' => 'Débriefing de l’équipage',
                        'color' => 'green',
                    ],
                ],
            ],
        ];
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
                        'comments' => [
                            'Jalon contractuel : lancement des travaux.',
                            'Coordination avec les équipes embarquées.',
                            'Compte rendu transmis après les essais.',
                        ],
                        'subevents' => [
                            [
                                'start' => "{$year}-02-15",
                                'end' => "{$year}-03-05",
                                'type' => 'study',
                            ],
                            [
                                'start' => "{$year}-03-10",
                                'end' => "{$year}-04-10",
                                'type' => 'work',
                            ],
                            [
                                'start' => "{$year}-04-12",
                                'end' => "{$year}-04-18",
                                'type' => 'test',
                            ],
                        ],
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
        $date = now()->toDateString();
        $lendemain = now()->addDay()->toDateString();

        return [
            [
                'label' => 'Équipe sécurité',
                'events' => [
                    [
                        'start' => "{$date} 08:00",
                        'end' => "{$date} 10:00",
                        'label' => 'Exercice sécurité',
                        'description' => 'Exercice de deux heures avec coordination de l’équipage',
                        'color' => 'red',
                        'comments' => [
                            'Durée prévue : 2 heures.',
                            'Chef d’exercice : officier de quart.',
                            'Compte rendu après l’exercice.',
                        ],
                        'subevents' => [
                            [
                                'start' => "{$date} 08:00",
                                'end' => "{$date} 08:15",
                                'type' => 'briefing',
                            ],
                            [
                                'start' => "{$date} 08:15",
                                'end' => "{$date} 09:45",
                                'type' => 'exercise',
                            ],
                            [
                                'start' => "{$date} 09:45",
                                'end' => "{$date} 10:00",
                                'type' => 'debriefing',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'label' => 'Passerelle',
                'events' => [
                    [
                        'start' => "{$date} 06:45",
                        'end' => "{$lendemain} 07:30",
                        'label' => 'Briefing manœuvre',
                        'description' => 'Préparation de la manœuvre et répartition des rôles',
                        'color' => 'blue',
                        'comments' => [
                            'Durée : 45 minutes.',
                            'Participants : équipe passerelle.',
                            'Supports : carte et consignes.',
                        ],
                        'subevents' => [
                            [
                                'start' => "{$date} 06:45",
                                'end' => "{$date} 07:30",
                                'type' => 'briefing',
                            ],
                        ],
                    ],
                    [
                        'start' => "{$date} 10:45",
                        'type' => 'milestone',
                        'label' => 'COMTEL OPCON',
                        'color' => 'blue',
                    ],
                    [
                        'start' => "{$date} 13:00",
                        'end' => "{$date} 13:15",
                        'label' => 'Point de situation',
                        'description' => 'Brief de quinze minutes avant l’évolution prévue',
                        'color' => 'blue',
                    ],
                ],
            ],
            [
                'label' => 'Plage arrière',
                'events' => [
                    [
                        'start' => "{$date} 14:00",
                        'end' => "{$date} 15:00",
                        'label' => 'Séance de tir',
                        'description' => 'Séance d’une heure encadrée selon les procédures de sécurité du bord',
                        'color' => 'amber',
                        'comments' => [
                            'Durée : 1 heure.',
                            'Séance encadrée par l’équipe désignée.',
                            'Respect des procédures de sécurité du bord.',
                        ],
                        'subevents' => [
                            [
                                'start' => "{$date} 14:00",
                                'end' => "{$date} 14:15",
                                'type' => 'briefing',
                            ],
                            [
                                'start' => "{$date} 14:15",
                                'end' => "{$date} 14:45",
                                'type' => 'shooting',
                            ],
                            [
                                'start' => "{$date} 14:45",
                                'end' => "{$date} 15:00",
                                'type' => 'debriefing',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
