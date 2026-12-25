<?php
// trip_link.page_url holds paths on the public website, e.g. /blog-post/811/tpe2026
$public_url  = fn($page_url) => preg_match('#^https?://#i', $page_url) ? $page_url : 'https://lee.ratinan.com/' . ltrim($page_url, '/');

$format_date = fn($date) => date(DATE_FORMAT_UI, strtotime($date));
// Keep a time on one line
$format_at   = fn($format, $timestamp) => '<span class="nowrap">' . date($format, $timestamp) . '</span>';
// Midnight means that the time is not known
$format_time = fn($datetime) => $format_at(str_ends_with($datetime, '00:00:00') ? DATE_FORMAT_UI : DATETIME_FORMAT_UI, strtotime($datetime));
$format_zone = fn($timezone) => str_replace('_', ' ', basename($timezone ?? ''));
$format_port = fn($code, $name) => empty($name) ? '' : trim('<b>' . esc($code ?? '') . '</b> ' . esc($name));
// Join the non-empty parts, these must be escaped already
$join        = fn(array $parts) => implode('&nbsp;<i>&middot;</i> ', array_filter($parts, fn($part) => '' !== trim((string) $part)));
// Spell out the tags in the details, each as its own part
$tags        = ['[R]' => "\nreturn trip\n", '[RI]' => "\nreimbursed trip\n", '[C]' => "\nconnecting flight\n", '[CP]' => "\ncompany-paid\n"];
$details     = fn($row) => $join(array_map(fn($part) => esc(trim($part)), explode("\n", strtr($row['journey_details'] ?? '', $tags))));
// Entry or exit: date at port. An open-ended journey has no exit date, or 2099-12-31
$format_side = fn($label, $date, $port) => '<small>' . $label . '</small> '
    . (empty($date) || str_starts_with($date, '2099-12-31') ? 'Not yet' : '<span class="nowrap">' . $format_date($date) . '</span>' . ('' === $port ? '' : ' at ' . $port));
// First line, and second line if there is any
$two_lines   = fn($first, $second) => $first . ('' === $second ? '' : '<br>' . $second);
$status      = fn($row) => 'as_planned' == $row['journey_status'] ? '' : '<span class="canceled">Canceled</span> ';
$file_link   = fn($row) => preg_match('#^https?://#i', $row['google_drive_link'] ?? '') ? '<a href="' . esc($row['google_drive_link'], 'attr') . '" target="_blank" rel="noopener">File</a>' : '';
$cost        = function ($row) {
    $lines = [];
    if (0 < $row['price_amount']) {
        $lines[] = esc($row['price_currency_code']) . ' ' . number_format($row['price_amount'], 2);
    }
    if (0 < $row['charged_amount']) {
        $lines[] = '<small>charged ' . esc($row['charged_currency_code']) . ' ' . number_format($row['charged_amount'], 2) . '</small>';
    }
    return implode('<br>', $lines);
};

// Put all types of records in the same columns: when, what, info, cost
$get_records = function (array $data) use ($format_date, $format_at, $format_time, $format_zone, $format_port, $join, $details, $two_lines, $status, $file_link, $cost) {
    $records = [];
    foreach ($data['transport'] ?? [] as $row) {
        $departure = strtotime($row['departure_date_time']);
        $arrival   = strtotime($row['arrival_date_time']);
        $when      = $format_date($row['departure_date_time']);
        $duration  = '';
        if ('Y' == $row['is_time_known']) {
            $same_day = date('Ymd', $departure) == date('Ymd', $arrival);
            $when     = $two_lines(
                $format_at(DATETIME_FORMAT_UI, $departure) . ' <small>' . esc($format_zone($row['departure_timezone'])) . '</small>',
                '&rarr; ' . $format_at($same_day ? TIME_FORMAT_UI : DATETIME_FORMAT_UI, $arrival) . ' <small>' . esc($format_zone($row['arrival_timezone'])) . '</small>'
            );
            $duration = intdiv((int) $row['trip_duration'], 60) . 'h ' . $row['trip_duration'] % 60 . 'm';
        }
        $records['Transport'][] = [
            $when,
            $two_lines(
                $status($row) . $format_port($row['departure_port_code'], $row['departure_port_name']),
                '&rarr; ' . $format_port($row['arrival_port_code'], $row['arrival_port_name'])
            ),
            $two_lines(
                $join([
                    empty($row['flight_number']) ? '' : '<b>' . esc($row['flight_number']) . '</b>',
                    esc($row['operator_name'] ?? ''),
                    empty($row['pnr_number']) ? '' : 'PNR ' . esc($row['pnr_number']),
                    esc(ucfirst(str_replace('_', ' ', $row['mode_of_transport'] ?? ''))),
                    esc($row['craft_type'] ?? ''),
                ]),
                $join([
                    0 < $row['distance_traveled'] ? number_format($row['distance_traveled']) . ' km' : '',
                    $duration,
                    $details($row),
                    $file_link($row),
                ])
            ),
            $cost($row),
        ];
    }
    foreach ($data['accommodation'] ?? [] as $row) {
        $has_time          = !str_ends_with($row['check_in_date'], '00:00:00') || !str_ends_with($row['check_out_date'], '00:00:00');
        $records['Stay'][] = [
            $format_time($row['check_in_date']) . ($has_time ? '<br>&rarr; ' : ' &ndash; ') . $format_time($row['check_out_date']),
            $status($row) . '<b>' . esc($row['hotel_name']) . '</b>' . (empty($row['hotel_address']) ? '' : '<br><small>' . esc($row['hotel_address']) . '</small>'),
            $two_lines(
                $join([
                    $row['night_count'] . (1 == $row['night_count'] ? ' night' : ' nights'),
                    esc($row['room_type'] ?? ''),
                    'Y' == $row['breakfast_included'] ? 'Breakfast included' : '',
                    empty($row['booking_channel']) ? '' : 'via ' . esc($row['booking_channel']),
                ]),
                $join([$details($row), $file_link($row)])
            ),
            $cost($row),
        ];
    }
    foreach ($data['attraction'] ?? [] as $row) {
        $records['Attraction'][] = [
            $format_date($row['attraction_date']),
            $status($row) . '<b>' . esc($row['attraction_title']) . '</b>',
            $join([
                esc($row['attraction_type'] ?? ''),
                $details($row),
                $file_link($row),
            ]),
            $cost($row),
        ];
    }
    return $records;
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Export Journey</title>
    <link rel="shortcut icon" href="<?= base_url('file/favicon.jpg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Condensed:wght@400;600&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/flag-icon/css/flag-icon.min.css') ?>" rel="stylesheet">
    <style>
        :root {--ink: #1c2430; --muted: #5a6573; --line: #d5dae0; --accent: #1f5f8b;}
        * {box-sizing: border-box;}
        body {max-width: 1100px; margin: 24px auto; padding: 0 16px; color: var(--ink); background: #fff; font: 14px/1.4 'IBM Plex Sans Condensed', 'Arial Narrow', Arial, sans-serif; font-variant-numeric: tabular-nums;}
        a {color: var(--accent);}
        b, h1, h2, th {font-weight: 600;}
        small {font-size: .88em; color: var(--muted);}
        i {font-style: normal; color: var(--muted);}
        .top {display: flex; align-items: baseline; gap: 12px; padding-bottom: 6px; border-bottom: 2px solid var(--ink);}
        .top h1 {margin: 0; font-size: 1.5em;}
        .top button {margin-left: auto; padding: 4px 14px; font: inherit; color: #fff; background: var(--accent); border: 0; border-radius: 4px; cursor: pointer;}
        .journey {padding: 6px 0; border-bottom: 1px solid var(--line);}
        .head {display: grid; grid-template-columns: 11.5% 31% 31% 1fr;}
        .head > * {padding-right: 6px;}
        .head h2 {margin: 0; font-size: 1em;}
        .trip {margin-top: 4px;}
        .nowrap {white-space: nowrap;}
        .code {padding: 0 5px; font-weight: 600; color: var(--accent); text-decoration: none; border: 1px solid currentColor; border-radius: 3px; margin-right: 4px;}
        .canceled {font-weight: 600; color: #b3261e;}
        table {width: 100%; margin-top: 3px; border-collapse: collapse; table-layout: fixed;}
        th, td {padding: 1px 6px 1px 0; text-align: left; vertical-align: top; overflow-wrap: break-word;}
        th {width: 7%; font-size: .88em; color: var(--muted);}
        .when {width: 21%;}
        .info {width: 39%;}
        .cost {width: 11.5%; padding-right: 0; text-align: right;}
        @media screen and (max-width: 700px) {
            .head {display: block;}
            table, tbody, tr, th, td {display: block; width: auto !important; text-align: left !important;}
            tr {padding: 4px 0;}
            th:empty, td:empty {display: none;}
        }
        @page {size: A4; margin: 10mm;}
        @media print {
            body {max-width: none; margin: 0; padding: 0; font-size: 8pt; line-height: 1.25;}
            a {text-decoration: none;}
            .top button {display: none;}
            .journey {padding: 3px 0;}
            .head, .trip {break-inside: avoid; break-after: avoid;}
            .journey > :last-child {break-after: auto;}
            /* Keep short journeys on one page, long ones may split between rows */
            .journey:not(:has(tr:nth-child(5))) {break-inside: avoid;}
            tr {break-inside: avoid;}
            .flag-icon {print-color-adjust: exact; -webkit-print-color-adjust: exact;}
        }
    </style>
</head>
<body>
<header class="top">
    <h1>Journey</h1>
    <small><?= number_format(count($journey)) ?> entries, printed <?= date(DATE_FORMAT_UI) ?>. All confirmed unless marked canceled.</small>
    <button type="button" onclick="window.print()">Print</button>
</header>
<?php foreach ($journey as $data) : ?>
    <?php
    if (empty($data['master'])) {
        continue;
    }
    $master     = $data['master'];
    $trip       = $data['trip'];
    $entry_port = $format_port($master['entry_port_code'], $master['entry_port_name']);
    $exit_port  = $format_port($master['exit_port_code'], $master['exit_port_name']);
    ?>
    <section class="journey">
        <div class="head">
            <h2><span class="flag-icon flag-icon-<?= esc(strtolower($master['country_code']), 'attr') ?>"></span> <?= esc($countries[$master['country_code']]['common_name'] ?? $master['country_code']) ?></h2>
            <div><?= $status($master) ?><?= $format_side('ENTRY', $master['date_entry'], $entry_port) ?></div>
            <div><?= $format_side('EXIT', $master['date_exit'], $exit_port) ?></div>
            <div><?= $join([
                0 < $master['day_count'] ? number_format($master['day_count']) . (1 == $master['day_count'] ? ' day' : ' days') : '',
                esc($master['visa_info'] ?? ''),
                $details($master)
            ]) ?></div>
        </div>
        <?php if (!empty($master['trip_code'])) : ?>
            <div class="trip">
                <?php $gallery = array_column($trip['links'] ?? [], 'page_url', 'link_type')['gallery'] ?? ''; ?>
                <?php if ('' !== $gallery) : ?>
                    <a class="code" href="<?= esc($public_url($gallery), 'attr') ?>" target="_blank" rel="noopener"><?= esc(strtoupper($master['trip_code'])) ?></a>
                <?php else : ?>
                    <span class="code"><?= esc(strtoupper($master['trip_code'])) ?></span>
                <?php endif; ?>
                <?php if (!empty($trip)) : ?>
                    <b><?= esc($trip['trip_title']) ?></b>
                    <?php
                    $links = [];
                    foreach ($trip['links'] as $link) {
                        if ('gallery' == $link['link_type']) {
                            continue; // The trip code links to it
                        }
                        $links[] = esc($link_types[$link['link_type']] ?? $link['link_type']) . ': <a href="' . esc($public_url($link['page_url']), 'attr') . '" target="_blank" rel="noopener">' . esc($link['page_title']) . '</a>';
                    }
                    $locations = ucwords(str_replace(['-', ','], [' ', ', '], $trip['trip_locations'] ?? ''));
                    $trip_info = $join(array_merge([esc($trip['trip_subtitle'] ?? ''), esc($locations)], $links));
                    ?>
                    <?php if ('' !== $trip_info) : ?><small><?= $trip_info ?></small><?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php $records = $get_records($data); ?>
        <?php if (!empty($records)) : ?>
            <table>
                <?php foreach ($records as $type => $rows) : ?>
                    <?php foreach ($rows as $index => [$when, $what, $info, $amount]) : ?>
                        <tr>
                            <th scope="row"><?= 0 == $index ? $type : '' ?></th>
                            <td class="when"><?= $when ?></td>
                            <td><?= $what ?></td>
                            <td class="info"><?= $info ?></td>
                            <td class="cost"><?= $amount ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
</body>
</html>
