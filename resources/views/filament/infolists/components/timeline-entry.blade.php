<x-filament-infolists::entry-wrapper :entry="$entry">
    <div class="fi-timeline fi-timeline-period-{{ $timelinePeriod }} overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
        <div class="fi-timeline-canvas">
            <div class="fi-timeline-heading">
                <div class="fi-timeline-row-label"></div>
                <div class="fi-timeline-calendar">
                    <div class="fi-timeline-period-label">{{ $timelineHeading }}</div>
                    @if ($timelinePeriod === 'year')
                        <div class="fi-timeline-quarters">
                            @foreach ($timelineQuarters as $quarter)
                                <div
                                    class="fi-timeline-quarter"
                                    style="left: {{ $quarter['left'] }}%; width: {{ $quarter['width'] }}%;"
                                >
                                    {{ $quarter['label'] }}
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <div class="fi-timeline-ticks">
                        @foreach ($timelineTicks as $tick)
                            <div
                                class="fi-timeline-tick"
                                style="left: {{ $tick['left'] }}%;"
                            >
                                {{ $tick['label'] }}
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @forelse ($timelineRows as $row)
                <div class="fi-timeline-row" style="min-height: {{ $row['height'] }}px;">
                    <div class="fi-timeline-row-label">{{ $row['label'] }}</div>
                    <div class="fi-timeline-track">
                        @foreach ($timelineTicks as $tick)
                            <div
                                class="fi-timeline-tick-line"
                                style="left: {{ $tick['left'] }}%;"
                                aria-hidden="true"
                            ></div>
                        @endforeach

                        @foreach ($row['events'] as $event)
                            @php($eventColor = $timelineColors[$event['color']])

                            @if ($event['type'] === 'milestone')
                                <div
                                    class="fi-timeline-event fi-timeline-milestone"
                                    style="left: {{ $event['left'] }}%; top: {{ $event['lane'] * $row['laneHeight'] + 8 }}px; --fi-timeline-event-color: {{ $eventColor }};"
                                    title="{{ $event['startLabel'] }} — {{ $event['label'] }} {{ $event['description'] }}"
                                >
                                    <span class="fi-timeline-date">{{ $event['startLabel'] }}</span>
                                    <span class="fi-timeline-diamond" aria-hidden="true"></span>
                                    <span class="fi-timeline-event-label">{{ $event['label'] }}</span>
                                    @if ($event['description'] !== '')
                                        <span class="fi-timeline-description">{{ $event['description'] }}</span>
                                    @endif
                                    @if ($event['comments'] !== [])
                                        <span class="fi-timeline-comments" style="top: calc(100% + {{ $event['commentsOffset'] }}px);">
                                            @foreach ($event['comments'] as $comment)
                                                <span style="color: {{ $comment['color'] }};">{{ $comment['text'] }}</span>
                                            @endforeach
                                        </span>
                                    @endif
                                </div>
                            @elseif ($event['type'] === 'note')
                                <div
                                    class="fi-timeline-event fi-timeline-note"
                                    style="left: {{ $event['left'] }}%; top: {{ $event['lane'] * $row['laneHeight'] + 8 }}px; --fi-timeline-event-color: {{ $eventColor }};"
                                >
                                    <span class="fi-timeline-date">{{ $event['startLabel'] }}</span>
                                    <span class="fi-timeline-event-label">{{ $event['label'] }}</span>
                                    @if ($event['description'] !== '')
                                        <span class="fi-timeline-description">{{ $event['description'] }}</span>
                                    @endif
                                    @if ($event['comments'] !== [])
                                        <span class="fi-timeline-comments" style="top: calc(100% + {{ $event['commentsOffset'] }}px);">
                                            @foreach ($event['comments'] as $comment)
                                                <span style="color: {{ $comment['color'] }};">{{ $comment['text'] }}</span>
                                            @endforeach
                                        </span>
                                    @endif
                                </div>
                            @else
                                <div
                                    class="fi-timeline-event fi-timeline-bar"
                                    style="left: {{ $event['left'] }}%; width: {{ $event['width'] }}%; top: {{ $event['lane'] * $row['laneHeight'] + 8 }}px; --fi-timeline-event-color: {{ $eventColor }};"
                                    title="{{ $event['startLabel'] }} – {{ $event['endLabel'] }} — {{ $event['label'] }} {{ $event['description'] }}"
                                >
                                    <span class="fi-timeline-bar-start">{{ $event['startLabel'] }}</span>
                                    <span class="fi-timeline-bar-content">{{ $event['label'] }}</span>
                                    <span class="fi-timeline-bar-end">{{ $event['endLabel'] }}</span>
                                    @if ($event['description'] !== '' && $event['subevents'] === [])
                                        <span class="fi-timeline-description">{{ $event['description'] }}</span>
                                    @endif
                                    @foreach ($event['subevents'] as $subevent)
                                        <span
                                            class="fi-timeline-subevent-bar"
                                            style="left: {{ $subevent['relativeLeft'] }}%; width: {{ $subevent['relativeWidth'] }}%; top: calc(100% + 4px + {{ $subevent['lane'] * 14 }}px); --fi-timeline-event-color: {{ $subevent['color'] }}; --fi-timeline-subevent-thickness: {{ $subevent['thickness'] }};"
                                            title="{{ $subevent['startLabel'] }} – {{ $subevent['endLabel'] }} — {{ $subevent['type'] }}"
                                        ></span>
                                    @endforeach
                                    @if ($event['comments'] !== [])
                                        <span class="fi-timeline-comments" style="top: calc(100% + {{ $event['commentsOffset'] }}px);">
                                            @foreach ($event['comments'] as $comment)
                                                <span style="color: {{ $comment['color'] }};">{{ $comment['text'] }}</span>
                                            @endforeach
                                        </span>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="fi-timeline-empty">Aucun événement à afficher.</div>
            @endforelse
        </div>
    </div>

    <style>
        .fi-timeline-canvas { min-width: 900px; color: #374151; font-size: .75rem; white-space: nowrap; }
        .fi-timeline-period-day .fi-timeline-canvas { min-width: 1440px; }
        .dark .fi-timeline-canvas { color: #d1d5db; }
        .fi-timeline-heading, .fi-timeline-row { display: grid; grid-template-columns: 10rem minmax(0, 1fr); }
        .fi-timeline-heading { background: #f9fafb; border-bottom: 1px solid #d1d5db; }
        .dark .fi-timeline-heading { background: #111827; border-color: #4b5563; }
        .fi-timeline-calendar { position: relative; min-height: 3.75rem; }
        .fi-timeline-period-label { height: 1.75rem; text-align: center; font-weight: 600; }
        .fi-timeline-quarters { position: relative; height: 1.25rem; }
        .fi-timeline-quarter { position: absolute; text-align: center; border-left: 1px solid #e5e7eb; }
        .fi-timeline-ticks { position: relative; height: 2rem; border-top: 1px solid #e5e7eb; }
        .fi-timeline-tick { position: absolute; top: .25rem; transform: translateX(-50%); white-space: nowrap; }
        .fi-timeline-tick:first-child { transform: none; }
        .fi-timeline-row { border-bottom: 1px solid #d1d5db; }
        .fi-timeline-row-label { display: flex; align-items: center; padding: .5rem; border-right: 1px solid #d1d5db; font-weight: 500; }
        .fi-timeline-track { position: relative; }
        .fi-timeline-tick-line { position: absolute; inset-block: 0; border-left: 1px solid #e5e7eb; }
        .dark .fi-timeline-tick-line, .dark .fi-timeline-ticks, .dark .fi-timeline-quarter { border-color: #374151; }
        .fi-timeline-event { position: absolute; z-index: 1; display: flex; align-items: center; white-space: nowrap; }
        .fi-timeline-date { padding-inline: .2rem; font-size: .65rem; }
        .fi-timeline-bar { min-width: 0; height: 1rem; background: var(--fi-timeline-event-color); color: white; }
        .fi-timeline-bar-start, .fi-timeline-bar-end { position: absolute; top: -1rem; color: #374151; font-size: .65rem; }
        .dark .fi-timeline-bar-start, .dark .fi-timeline-bar-end { color: #d1d5db; }
        .fi-timeline-bar-start { left: 0; transform: translateX(-100%); }
        .fi-timeline-bar-end { right: 0; transform: translateX(100%); }
        .fi-timeline-bar-content { flex: none; overflow: visible; padding-inline: .25rem; white-space: nowrap; }
        .fi-timeline-subevent-bar { position: absolute; z-index: 2; display: block; min-width: 1px; height: var(--fi-timeline-subevent-thickness); background: var(--fi-timeline-event-color); }
        .fi-timeline-comments { position: absolute; left: 0; display: grid; grid-template-rows: repeat(3, 14px); }
        .fi-timeline-comments > span { white-space: nowrap; }
        .fi-timeline-milestone { transform: translateX(-.4rem); }
        .fi-timeline-diamond { width: .5rem; height: .5rem; flex: none; transform: rotate(45deg); background: var(--fi-timeline-event-color); }
        .fi-timeline-event-label { padding-inline: .25rem; font-weight: 600; }
        .fi-timeline-note { display: block; color: var(--fi-timeline-event-color); font-weight: 600; white-space: nowrap; }
        .fi-timeline-description { position: absolute; top: 100%; left: 0; padding: .1rem .25rem; color: var(--fi-timeline-event-color); font-size: .65rem; line-height: 1.15; white-space: nowrap; }
        .fi-timeline-empty { padding: 1rem; text-align: center; }
    </style>
</x-filament-infolists::entry-wrapper>
