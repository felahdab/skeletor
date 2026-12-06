<x-filament-infolists::entry-wrapper :entry="$entry">
    <div class="fi-arrow-timeline-container">
        @php($pdfExportAction = $entry->getAction('exportPdf'))
        @if (($timelineNavigation !== null) || ($timelinePeriodOptions !== []) || $pdfExportAction)
            <div class="fi-arrow-timeline-navigation">
                <div class="fi-arrow-timeline-navigation-arrows">
                    @if ($timelineNavigation !== null)
                        <x-filament::button
                            type="button"
                            color="gray"
                            size="sm"
                            icon="heroicon-m-chevron-left"
                            wire:click="$set('{{ $timelineNavigation['statePath'] }}', '{{ $timelineNavigation['previousDate'] }}')"
                            aria-label="Période précédente"
                        >
                            Précédent
                        </x-filament::button>
                        <x-filament::button
                            type="button"
                            color="gray"
                            size="sm"
                            icon="heroicon-m-chevron-right"
                            icon-position="after"
                            wire:click="$set('{{ $timelineNavigation['statePath'] }}', '{{ $timelineNavigation['nextDate'] }}')"
                            aria-label="Période suivante"
                        >
                            Suivant
                        </x-filament::button>
                    @endif
                </div>

                @if ($timelinePeriodOptions !== [])
                    <div class="fi-arrow-timeline-period-options" role="group" aria-label="Échelle de temps">
                        @php($periodLabels = ['day' => 'Jour', 'week' => 'Semaine', 'month' => 'Mois', 'year' => 'Année'])
                        @foreach ($timelinePeriodOptions['options'] as $periodOption)
                            <x-filament::button
                                type="button"
                                :color="$periodOption === $timelinePeriodOptions['current'] ? 'primary' : 'gray'"
                                size="sm"
                                :aria-pressed="$periodOption === $timelinePeriodOptions['current']"
                                wire:click="$set('{{ $timelinePeriodOptions['statePath'] }}', '{{ $periodOption }}')"
                            >
                                {{ $periodLabels[$periodOption] }}
                            </x-filament::button>
                        @endforeach
                    </div>
                @endif

                @if ($pdfExportAction)
                    @php($pdfExportHandler = $pdfExportAction->getLivewireClickHandler())
                    <div class="fi-arrow-timeline-export">
                        <x-filament::button
                            type="button"
                            color="gray"
                            size="sm"
                            icon="heroicon-o-arrow-down-tray"
                            wire:click="{{ $pdfExportHandler }}"
                            wire:loading.attr="disabled"
                            wire:target="{{ $pdfExportHandler }}"
                        >
                            Exporter en PDF
                        </x-filament::button>
                    </div>
                @endif
            </div>
        @endif

        <div class="fi-arrow-timeline fi-arrow-timeline-period-{{ $timelinePeriod }} overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700" style="--fi-arrow-timeline-lane-height: {{ $timelineEventLaneHeight }}px;">
            <div class="fi-arrow-timeline-canvas">
                <div class="fi-arrow-timeline-heading">
                    <div class="fi-arrow-timeline-row-label"></div>
                    <div class="fi-arrow-timeline-calendar">
                        <div class="fi-arrow-timeline-period-label">{{ $timelineHeading }}</div>
                        <div class="fi-arrow-timeline-ticks">
                            @foreach ($timelineTicks as $tick)
                                <div class="fi-arrow-timeline-tick" style="left: {{ $tick['left'] }}%;">
                                    {{ $tick['label'] }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                @forelse ($timelineRows as $row)
                    <div class="fi-arrow-timeline-row" style="min-height: {{ $row['height'] }}px;">
                        <div class="fi-arrow-timeline-row-label">{{ $row['label'] }}</div>
                        <div class="fi-arrow-timeline-track">
                            @foreach ($timelineTicks as $tick)
                                <div class="fi-arrow-timeline-tick-line" style="left: {{ $tick['left'] }}%;" aria-hidden="true"></div>
                            @endforeach

                            @foreach ($row['events'] as $event)
                                <div
                                    class="fi-arrow-timeline-event"
                                    style="left: {{ $event['left'] }}%; width: {{ $event['width'] }}%; top: {{ $event['lane'] * $timelineEventLaneHeight }}px; --fi-arrow-timeline-event-color: {{ $timelineColors[$event['color']] }};"
                                    title="{{ $event['startLabel'] }} – {{ $event['endLabel'] }} — {{ $event['label'] }}"
                                >
                                    <span class="fi-arrow-timeline-label">{{ $event['label'] }}</span>
                                    <span class="fi-arrow-timeline-date fi-arrow-timeline-date-start">{{ $event['startLabel'] }}</span>
                                    <span class="fi-arrow-timeline-date fi-arrow-timeline-date-end">{{ $event['endLabel'] }}</span>
                                    <span class="fi-arrow-timeline-arrow" aria-hidden="true">
                                        <span class="fi-arrow-timeline-head-left"></span>
                                        <span class="fi-arrow-timeline-head-right"></span>
                                    </span>
                                    @if ($event['comments'] !== [])
                                        <span class="fi-arrow-timeline-comments">
                                            @foreach ($event['comments'] as $comment)
                                                <span style="color: {{ $comment['color'] }};">
                                                    @if ($comment['text'] !== '')
                                                        <strong>{{ $comment['label'] }} :</strong> {{ $comment['text'] }}
                                                    @endif
                                                </span>
                                            @endforeach
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="fi-arrow-timeline-empty">Aucun événement à afficher.</div>
                @endforelse
            </div>
        </div>
    </div>

    <style>
        .fi-arrow-timeline-navigation { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .5rem; }
        .fi-arrow-timeline-navigation-arrows, .fi-arrow-timeline-period-options { display: flex; flex-wrap: wrap; gap: .375rem; }
        .fi-arrow-timeline-canvas { min-width: 1200px; }
        .fi-arrow-timeline-period-day .fi-arrow-timeline-canvas { min-width: 1440px; }
        .fi-arrow-timeline-heading, .fi-arrow-timeline-row { display: grid; grid-template-columns: 10rem minmax(0, 1fr); }
        .fi-arrow-timeline-heading { background: #f9fafb; border-bottom: 1px solid #d1d5db; }
        .dark .fi-arrow-timeline-heading { background: #111827; border-color: #4b5563; }
        .fi-arrow-timeline-calendar { position: relative; min-height: 3.75rem; }
        .fi-arrow-timeline-period-label { height: 1.75rem; text-align: center; font-weight: 600; }
        .fi-arrow-timeline-ticks { position: relative; height: 2rem; border-top: 1px solid #e5e7eb; }
        .fi-arrow-timeline-tick { position: absolute; top: .25rem; transform: translateX(-50%); white-space: nowrap; }
        .fi-arrow-timeline-tick:first-child { transform: none; }
        .fi-arrow-timeline-row { border-bottom: 1px solid #d1d5db; }
        .fi-arrow-timeline-row-label { display: flex; align-items: center; padding: .5rem; border-right: 1px solid #d1d5db; font-weight: 500; }
        .fi-arrow-timeline-track { position: relative; }
        .fi-arrow-timeline-tick-line { position: absolute; inset-block: 0; border-left: 1px solid #e5e7eb; }
        .dark .fi-arrow-timeline-tick-line, .dark .fi-arrow-timeline-ticks { border-color: #374151; }
        .fi-arrow-timeline-event { position: absolute; height: var(--fi-arrow-timeline-lane-height); white-space: nowrap; }
        .fi-arrow-timeline-label { position: absolute; top: 0; left: 50%; z-index: 1; transform: translateX(-50%); padding-inline: .25rem; background: #fff; color: #1f2937; font-weight: 600; }
        .dark .fi-arrow-timeline-label { background: #111827; color: #f9fafb; }
        .fi-arrow-timeline-date { position: absolute; top: 23px; color: #374151; font-size: .65rem; }
        .dark .fi-arrow-timeline-date { color: #d1d5db; }
        .fi-arrow-timeline-date-start { left: 0; transform: translateX(-100%); }
        .fi-arrow-timeline-date-end { right: 0; transform: translateX(100%); }
        .fi-arrow-timeline-arrow { position: absolute; top: 38px; left: 0; width: 100%; height: 12px; }
        .fi-arrow-timeline-arrow::before { position: absolute; top: 5px; right: 4px; left: 4px; height: 2px; background: var(--fi-arrow-timeline-event-color); content: ''; }
        .fi-arrow-timeline-head-left, .fi-arrow-timeline-head-right { position: absolute; top: 0; width: 8px; height: 12px; background: var(--fi-arrow-timeline-event-color); }
        .fi-arrow-timeline-head-left { left: 0; clip-path: polygon(100% 0, 0 50%, 100% 100%); }
        .fi-arrow-timeline-head-right { right: 0; clip-path: polygon(0 0, 100% 50%, 0 100%); }
        .fi-arrow-timeline-comments { position: absolute; top: 54px; left: 50%; display: grid; grid-template-rows: repeat(2, 14px); transform: translateX(-50%); text-align: center; font-size: .7rem; }
        .fi-arrow-timeline-comments > span { white-space: nowrap; }
        .fi-arrow-timeline-empty { padding: 1rem; text-align: center; }
    </style>
</x-filament-infolists::entry-wrapper>
