<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
            font-family: DejaVu Sans, sans-serif;
        }

        body {
            color: #1f2937;
            font-size: 9px;
        }

        h1 {
            margin: 0 0 4px;
            font-size: 18px;
        }

        .subtitle {
            margin-bottom: 12px;
            color: #6b7280;
        }

        .timeline {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .timeline th,
        .timeline td {
            padding: 5px;
            border-bottom: 1px solid #d1d5db;
            vertical-align: top;
        }

        .timeline th:first-child,
        .timeline td:first-child {
            width: 16%;
        }

        .timeline th:last-child,
        .timeline td:last-child {
            width: 84%;
        }

        .timeline th {
            font-weight: normal;
            text-align: left;
        }

        .period-label {
            margin-bottom: 8px;
            font-size: 12px;
            font-weight: bold;
        }

        .quarters,
        .ticks,
        .track {
            position: relative;
            width: 100%;
        }

        .quarters {
            height: 15px;
            border-bottom: 1px solid #9ca3af;
        }

        .quarter {
            position: absolute;
            top: 0;
            overflow: visible;
            white-space: nowrap;
            color: #4b5563;
        }

        .ticks {
            height: 18px;
        }

        .tick {
            position: absolute;
            top: 2px;
            padding-left: 2px;
            border-left: 1px solid #d1d5db;
            white-space: nowrap;
            color: #6b7280;
            font-size: 7px;
        }

        .track {
            min-height: 76px;
            overflow: visible;
            border-left: 1px solid #d1d5db;
        }

        .tick-line {
            position: absolute;
            top: 0;
            bottom: 0;
            border-left: 1px dotted #e5e7eb;
        }

        .event {
            position: absolute;
            min-width: 1px;
            overflow: visible;
            white-space: nowrap;
        }

        .event-date {
            position: absolute;
            top: -13px;
            left: 0;
            color: #4b5563;
            font-size: 7px;
        }

        .event-bar {
            height: 7px;
            border-radius: 2px;
        }

        .milestone {
            position: absolute;
            top: 0;
            left: -4px;
            width: 8px;
            height: 8px;
            transform: rotate(45deg);
        }

        .note-marker {
            position: absolute;
            top: -2px;
            left: -1px;
            width: 2px;
            height: 14px;
        }

        .event-label {
            position: absolute;
            top: 9px;
            left: 0;
            font-weight: bold;
        }

        .event-description {
            position: absolute;
            top: 21px;
            left: 0;
            color: #4b5563;
        }

        .subevent {
            position: absolute;
            top: 27px;
            min-width: 1px;
            border-radius: 2px;
        }

        .comments {
            position: absolute;
            top: 38px;
            left: 0;
            width: 100%;
            font-size: 7px;
        }

        .comments > span {
            display: block;
        }

        .comment {
            height: 10px;
        }

        .week-day-text {
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .legend {
            margin-top: 12px;
            padding: 8px;
            border: 1px solid #d1d5db;
        }

        .legend-title {
            margin-bottom: 5px;
            font-weight: bold;
        }

        .legend-item {
            display: inline-block;
            margin: 0 16px 4px 0;
        }

        .legend-bar {
            display: inline-block;
            width: 24px;
            margin-right: 4px;
            vertical-align: middle;
        }

        .generated-at {
            margin-top: 8px;
            color: #6b7280;
            font-size: 7px;
        }
    </style>
</head>
<body>
    <h1>Chronologie</h1>
    <div class="subtitle">{{ $timelineHeading }}</div>

    <table class="timeline">
        <thead>
            <tr>
                <th></th>
                <th>
                    <div class="period-label">{{ $timelineHeading }}</div>
                    @if ($timelineQuarters !== [])
                        <div class="quarters">
                            @foreach ($timelineQuarters as $quarter)
                                <span class="quarter" style="left: {{ $quarter['left'] }}%; width: {{ $quarter['width'] }}%;">
                                    {{ $quarter['label'] }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                    <div class="ticks">
                        @foreach ($timelineTicks as $tick)
                            <span class="tick" style="left: {{ $tick['left'] }}%;">{{ $tick['label'] }}</span>
                        @endforeach
                    </div>
                </th>
            </tr>
        </thead>
        <tbody>
            @forelse ($timelineRows as $row)
                @php
                    $pdfLaneHeight = $row['laneHeight'];

                    foreach ($row['events'] as $rowEvent) {
                        $detailTop = $rowEvent['description'] !== '' ? 36 : 27;
                        $lastSubeventLane = empty($rowEvent['subevents'])
                            ? -1
                            : max(array_column($rowEvent['subevents'], 'lane'));
                        $lastSubeventThickness = empty($rowEvent['subevents'])
                            ? 0
                            : max(array_map(
                                fn (array $subevent): int => (int) rtrim($subevent['thickness'], 'px'),
                                array_filter($rowEvent['subevents'], fn (array $subevent): bool => $subevent['lane'] === $lastSubeventLane),
                            ));
                        $detailBottom = $detailTop + ($lastSubeventLane * 14) + $lastSubeventThickness;

                        if ($rowEvent['comments'] !== []) {
                            $detailBottom = max(
                                $detailBottom,
                                $detailTop + $rowEvent['commentsOffset'] + 30,
                            );
                        }

                        $pdfLaneHeight = max($pdfLaneHeight, 24 + $detailBottom + 8);
                    }

                    $laneCount = max(1, (int) ceil($row['height'] / $row['laneHeight']));
                @endphp
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td>
                        <div class="track" style="height: {{ $pdfLaneHeight * $laneCount }}px;">
                            @foreach ($timelineTicks as $tick)
                                <span class="tick-line" style="left: {{ $tick['left'] }}%;"></span>
                            @endforeach

                            @foreach ($row['events'] as $event)
                                @php
                                    $eventColor = $timelineColors[$event['color']];
                                    $weekDayTextLimit = max(1, (int) floor($event['width'] * 2));
                                @endphp
                                <div
                                    class="event"
                                    style="left: {{ $event['left'] }}%; width: {{ max($event['width'], 0.1) }}%; top: {{ $event['lane'] * $pdfLaneHeight + $timelineEventTopSpacing }}px;"
                                >
                                    <span @class(['event-date', 'week-day-text' => $timelineDisplayMode === 'week-by-day'])>
                                        @if ($timelineDisplayMode === 'week-by-day')
                                            {{ \Illuminate\Support\Str::limit($event['start']->format('H:i') . '–' . $event['end']->format('H:i'), $weekDayTextLimit) }}
                                        @else
                                            {{ $event['start']->format('d/m/Y H:i') }}
                                            @if (! $event['end']->equalTo($event['start']))
                                                – {{ $event['end']->format('d/m/Y H:i') }}
                                            @endif
                                        @endif
                                    </span>

                                    @if ($event['type'] === 'milestone')
                                        <span class="milestone" style="background: {{ $eventColor }};"></span>
                                    @elseif ($event['type'] === 'note')
                                        <span class="note-marker" style="background: {{ $eventColor }};"></span>
                                    @else
                                        <div class="event-bar" style="background: {{ $eventColor }};"></div>
                                    @endif

                                    @if ($event['label'] !== '')
                                        <span @class(['event-label', 'week-day-text' => $timelineDisplayMode === 'week-by-day'])>{{ $timelineDisplayMode === 'week-by-day' ? \Illuminate\Support\Str::limit($event['label'], $weekDayTextLimit) : $event['label'] }}</span>
                                    @endif
                                    @if ($event['description'] !== '')
                                        <span @class(['event-description', 'week-day-text' => $timelineDisplayMode === 'week-by-day'])>{{ $timelineDisplayMode === 'week-by-day' ? \Illuminate\Support\Str::limit($event['description'], $weekDayTextLimit) : $event['description'] }}</span>
                                    @endif

                                    @php($eventDetailTop = $event['description'] !== '' ? 36 : 27)
                                    @foreach ($event['subevents'] as $subevent)
                                        <span
                                            class="subevent"
                                            style="left: {{ $subevent['relativeLeft'] }}%; width: {{ max($subevent['relativeWidth'], 0.1) }}%; top: {{ $eventDetailTop + ($subevent['lane'] * 14) }}px; height: {{ $subevent['thickness'] }}; background: {{ $subevent['color'] }};"
                                        ></span>
                                    @endforeach

                                    @if ($event['comments'] !== [])
                                        <div class="comments {{ $timelineDisplayMode === 'week-by-day' ? 'week-day-text' : '' }}" style="top: {{ $eventDetailTop + $event['commentsOffset'] }}px;">
                                            @foreach ($event['comments'] as $comment)
                                                @if ($comment['text'] !== '')
                                                    <span @class(['week-day-text' => $timelineDisplayMode === 'week-by-day']) style="color: {{ $comment['color'] }};">
                                                        @if ($timelineDisplayMode === 'week-by-day')
                                                            {{ \Illuminate\Support\Str::limit($comment['label'] . ' : ' . $comment['text'], $weekDayTextLimit) }}
                                                        @else
                                                            <strong>{{ $comment['label'] }} :</strong> {{ $comment['text'] }}
                                                        @endif
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="2">Aucun événement pour cette période.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="legend">
        <div class="legend-title">Légende</div>
        @foreach ($timelineSubeventStyles as $type => $style)
            <span class="legend-item">
                <span class="legend-bar" style="height: {{ $style['thickness'] }}; background: {{ $style['color'] }};"></span>
                {{ $type }}
            </span>
        @endforeach
        @foreach ($timelineCommentLabels as $index => $label)
            <span class="legend-item" style="color: {{ $timelineCommentColors[$index] }};">
                {{ $label }}
            </span>
        @endforeach
    </div>

    <div class="generated-at">Généré le {{ now()->format('d/m/Y à H:i') }}</div>
</body>
</html>
