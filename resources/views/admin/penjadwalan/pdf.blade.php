<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Daftar Jadwal</title>
    <style>
        @page {
            margin: 1.7cm 1.3cm;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
            color: #000;
        }

        .section {
            page-break-after: always;
        }

        .section:last-child {
            page-break-after: auto;
        }

        .header {
            text-align: center;
            margin-bottom: 12px;
        }

        .header h1 {
            margin: 0;
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
            margin-top: 8px;
        }

        th,
        td {
            border-top: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            border-left: 0;
            padding: 5px 4px;
            vertical-align: top;
            font-size: 9pt;
        }

        th:first-child,
        td:first-child {
            border-left: 1px solid #000;
        }

        th {
            text-align: center;
            font-weight: bold;
        }

        thead th {
            border-bottom-width: 1px;
        }

        td.center {
            text-align: center;
        }

        td.no {
            width: 24px;
            text-align: center;
        }

        th.name-column,
        td.name-column {
            width: 185px;
        }

        td.npm {
            width: 74px;
            text-align: center;
        }

        td.time {
            width: 70px;
            text-align: center;
        }

        th.seminar-column,
        td.seminar-column {
            width: 58px;
            text-align: center;
        }

        .stacked-name {
            padding: 0;
        }

        .stacked-name .line {
            padding: 5px 4px;
            min-height: 20px;
        }

        .stacked-name .line + .line {
            border-top: 1px solid #000;
        }

        .notes {
            margin-top: 18px;
            font-size: 9pt;
            white-space: pre-line;
            display: inline-block;
            max-width: 360px;
        }

        .notes p {
            margin: 0;
        }

        .signature {
            margin-top: 22px;
            width: 300px;
            margin-left: auto;
            text-align: center;
            font-size: 10pt;
        }

        .signature-space {
            height: 68px;
        }

        .empty {
            text-align: center;
            padding: 14px 8px;
        }
    </style>
</head>
<body>
    @php
        $resolveDosenName = function ($jadwal, string $field, string $relation) {
            return $jadwal->{$field}
                ?? $jadwal->usulanSkripsi?->{$relation}?->name
                ?? '-';
        };

        $seminarLabel = function ($jenis) {
            return $jenis === 'sempro' ? 'Proposal' : 'Hasil';
        };
    @endphp

    @foreach($sections as $section)
        <div class="section">
            <div class="header">
                <h1>{{ $section['title'] }}</h1>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th class="name-column">Nama</th>
                        <th>NPM</th>
                        <th>Pembimbing</th>
                        <th>Penguji</th>
                        <th>Hari/Tanggal</th>
                        <th>Pukul</th>
                        @if($section['show_seminar_column'])
                            <th class="seminar-column">Seminar</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($section['items'] as $jadwal)
                        <tr>
                            <td class="no">{{ $loop->iteration }}</td>
                            <td class="name-column">{{ $jadwal->mahasiswa?->user?->name ?? '-' }}</td>
                            <td class="npm">{{ $jadwal->mahasiswa?->npm ?? '-' }}</td>
                            <td class="stacked-name">
                                <div class="line">{{ $resolveDosenName($jadwal, 'pembimbing_utama', 'pembimbingUtama') }}</div>
                                <div class="line">{{ $resolveDosenName($jadwal, 'pembimbing_pendamping', 'pembimbingPendamping') }}</div>
                            </td>
                            <td class="stacked-name">
                                <div class="line">{{ $resolveDosenName($jadwal, 'penguji_1', 'penguji1') }}</div>
                                <div class="line">{{ $resolveDosenName($jadwal, 'penguji_2', 'penguji2') }}</div>
                            </td>
                            <td class="center">{{ $jadwal->tanggal?->locale('id')->translatedFormat('l, d F Y') ?? '-' }}</td>
                            <td class="time">
                                @if($jadwal->jam_mulai)
                                    {{ $jadwal->jam_mulai->format('H.i') }} WIB
                                @else
                                    -
                                @endif
                            </td>
                            @if($section['show_seminar_column'])
                                <td class="seminar-column">{{ $seminarLabel($jadwal->jenis) }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $section['show_seminar_column'] ? 8 : 7 }}" class="empty">Tidak ada jadwal pada section ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="signature">
                <p>Bengkulu, {{ $printedAt->locale('id')->translatedFormat('d F Y') }}</p>
                <p>Koordinator Program Studi Informatika,</p>
                <div class="signature-space"></div>
                <p><strong><u>{{ $kaprodi?->name ?? '_______________________' }}</u></strong></p>
                <p>NIP. {{ $kaprodi?->username ?? '_______________________' }}</p>
            </div>

            @php
                $sectionNotes = trim((string) ($notesBySection[$section['key']] ?? ''));
            @endphp

            @if($sectionNotes !== '')
                <div class="notes">
                    <p>{{ $sectionNotes }}</p>
                </div>
            @endif
        </div>
    @endforeach
</body>
</html>
