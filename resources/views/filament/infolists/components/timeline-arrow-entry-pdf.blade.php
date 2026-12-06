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

        .ticks,
        .track {
            position: relative;
            width: 100%;
        }

        .ticks {
            height: 20px;
            border-bottom: 1px solid #9ca3af;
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
            text-align: center;
        }

        .event-label {
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            font-weight: bold;
        }

        .event-date {
            position: absolute;
            top: 21px;
            color: #4b5563;
            font-size: 7px;
        }

        .event-date-start {
            left: 0;
            transform: translateX(-100%);
        }

        .event-date-end {
            right: 0;
            transform: translateX(100%);
        }

        .event-arrow {
            position: absolute;
            top: 37px;
            left: 0;
            width: 100%;
            height: 10px;
        }

        .event-arrow-line {
            position: absolute;
            top: 4px;
            right: 5px;
            left: 5px;
            height: 2px;
        }

        .event-arrow-head {
            position: absolute;
            top: 0;
            width: 0;
            height: 0;
            border-top: 5px solid transparent;
            border-bottom: 5px solid transparent;
        }

        .event-arrow-head-left {
            left: 0;
            border-right: 7px solid;
        }

        .event-arrow-head-right {
            right: 0;
            border-left: 7px solid;
        }

        .event-comments {
            position: absolute;
            width: 260px;
            margin-left: -130px;
            font-size: 7px;
            line-height: 10px;
            text-align: center;
        }

        .event-comment {
            display: block;
            white-space: normal;
            overflow-wrap: break-word;
        }

        .empty {
            padding: 12px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>
<body>
    <h1>{{ $timelineHeading }}</h1>
    <div class="subtitle">Chronologie par flèches — {{ ucfirst($timelinePeriod) }}</div>

    <table class="timeline">
        <thead>
            <tr>
                <th></th>
                <th>
                    <div class="period-label">{{ $timelineHeading }}</div>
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
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td>
                        <div class="track" style="height: {{ $row['height'] }}px;">
                            @foreach ($timelineTicks as $tick)
                                <span class="tick-line" style="left: {{ $tick['left'] }}%;"></span>
                            @endforeach

                            @foreach ($row['events'] as $event)
                                <div
                                    class="event"
                                    style="left: {{ $event['left'] }}%; width: {{ $event['width'] }}%; top: {{ $event['lane'] * $timelineEventLaneHeight }}px; color: {{ $timelineColors[$event['color']] }};"
                                >
                                    <span class="event-label">{{ $event['label'] }}</span>
                                    <span class="event-date event-date-start">{{ $event['startLabel'] }}</span>
                                    <span class="event-date event-date-end">{{ $event['endLabel'] }}</span>
                                    <span class="event-arrow">
                                        <span class="event-arrow-line" style="background-color: {{ $timelineColors[$event['color']] }};"></span>
                                        <span class="event-arrow-head event-arrow-head-left" style="border-right-color: {{ $timelineColors[$event['color']] }};"></span>
                                        <span class="event-arrow-head event-arrow-head-right" style="border-left-color: {{ $timelineColors[$event['color']] }};"></span>
                                    </span>
                                </div>
                                @if ($event['comments'] !== [])
                                    <div
                                        class="event-comments"
                                        style="left: {{ $event['left'] + ($event['width'] / 2) }}%; top: {{ ($event['lane'] * $timelineEventLaneHeight) + 53 }}px;"
                                    >
                                        @foreach ($event['comments'] as $comment)
                                            @if ($comment['text'] !== '')
                                                <span class="event-comment" style="color: {{ $comment['color'] }};">
                                                    <strong>{{ $comment['label'] }} :</strong> {{ $comment['text'] }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="empty">Aucun groupe à afficher pour cette période.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
