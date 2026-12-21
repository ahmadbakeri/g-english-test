<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Sertifikat Peserta G-English Brain Champion 2027' }}</title>
    <style>
        @page {
            margin: 0;
            size: A4 landscape;
        }
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 297mm;
            font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif;
            color: #0f172a;
            background: #fffdf8;
        }
        .sheet {
            position: relative;
            width: 297mm;
            height: 209.5mm;
            overflow: hidden;
            page-break-after: always;
        }
        .sheet:last-child {
            page-break-after: auto;
        }
        .bg-layer {
            position: absolute;
            top: 0;
            left: 0;
            width: 297mm;
            height: 210mm;
            z-index: 1;
        }
        .content-layer {
            position: relative;
            z-index: 2;
            padding: 13mm 19mm 11mm 26mm;
        }
        table {
            border-collapse: collapse;
        }
        .header-table {
            width: 100%;
        }
        .org-name {
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 2.5px;
            color: #0a2240;
            text-transform: uppercase;
        }
        .org-sub {
            font-size: 8.5pt;
            color: #475569;
            letter-spacing: 1px;
            margin-top: 2px;
        }
        .serial-no {
            font-size: 7.5pt;
            font-weight: bold;
            color: #64748b;
            margin-top: 3px;
            letter-spacing: 0.6px;
        }
        .title-wrap {
            text-align: center;
            margin-top: 5mm;
        }
        .cert-title {
            font-family: 'DejaVu Serif', Georgia, serif;
            font-size: 36pt;
            font-weight: bold;
            letter-spacing: 6px;
            color: #0a2240;
            line-height: 1.05;
        }
        .cert-sub {
            margin-top: 2.5mm;
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 4.5px;
            color: #c98e12;
            text-transform: uppercase;
        }
        .gold-divider {
            width: 95mm;
            height: 2px;
            background-color: #d49b1a;
            margin: 3mm auto 0;
        }
        .recipient-wrap {
            text-align: center;
            margin-top: 6mm;
        }
        .presented-text {
            font-family: 'DejaVu Serif', Georgia, serif;
            font-style: italic;
            font-size: 12pt;
            color: #475569;
            margin-bottom: 3mm;
        }
        .student-name {
            font-family: 'DejaVu Serif', Georgia, serif;
            font-size: 27pt;
            font-weight: bold;
            color: #0a2240;
            line-height: 1.15;
            padding: 0 12mm 2.5mm;
            display: inline-block;
            border-bottom: 2.5px solid #d49b1a;
        }
        .student-name.long {
            font-size: 21pt;
        }
        .badges-row {
            margin-top: 4mm;
            text-align: center;
        }
        .school-badge {
            display: inline-block;
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #0a2240;
            font-size: 10pt;
            font-weight: bold;
            padding: 4px 14px;
            border-radius: 14px;
            margin-right: 6px;
        }
        .school-badge.internal {
            background-color: #fef3c7;
            border-color: #d49b1a;
            color: #78350f;
        }
        .cat-badge {
            display: inline-block;
            background-color: #0a2240;
            color: #f5c542;
            font-size: 9pt;
            font-weight: bold;
            padding: 4px 13px;
            border-radius: 14px;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        .citation {
            width: 212mm;
            margin: 5.5mm auto 0;
            text-align: center;
            font-size: 10.5pt;
            line-height: 1.6;
            color: #334155;
        }
        .citation strong {
            color: #0a2240;
        }
        .role-hl {
            color: #0a2240;
            font-weight: bold;
            border-bottom: 2px solid #f5c542;
            padding-bottom: 1px;
        }
        .footer-table {
            width: 100%;
            margin-top: 9mm;
        }
        .sig-cell {
            width: 39%;
            text-align: center;
            vertical-align: bottom;
        }
        .seal-cell {
            width: 22%;
            text-align: center;
            vertical-align: middle;
        }
        .sig-date {
            font-size: 8.8pt;
            color: #64748b;
            margin-bottom: 2px;
        }
        .sig-role {
            font-size: 8.5pt;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.7px;
        }
        .sig-gap {
            height: 16mm;
        }
        .sig-line {
            width: 60mm;
            border-bottom: 1.5px solid #0a2240;
            margin: 0 auto 2mm;
        }
        .sig-name {
            font-size: 10.5pt;
            font-weight: bold;
            color: #0a2240;
        }
        .sig-title {
            font-size: 8.2pt;
            color: #64748b;
            margin-top: 1px;
        }
    </style>
</head>
<body>
@foreach ($entries as $entry)
    @php
        $student = $entry['student'];
        $serial = $entry['serial'];
        $level = $entry['level'];
        $isInternal = ($level === 'Internal');
        $schoolDisplay = $isInternal
            ? 'Internal Genza English' . ($student->school_name ? ' (' . $student->school_name . ')' : '')
            : ($student->school_name ?: '-');
        $catDisplay = $isInternal
            ? 'Internal Genza English • ' . ($student->class_name ?: '-')
            : (in_array($level, ['SD', 'MI'], true)
                ? "Elementary ({$level}) • " . ($student->class_name ?: '-')
                : "Junior High ({$level}) • " . ($student->class_name ?: '-'));
        $isLongName = mb_strlen((string) $student->name) > 25;
    @endphp
    <div class="sheet">
        <img class="bg-layer" src="data:image/svg+xml;base64,{{ $bgSvgBase64 }}" alt="">

        <div class="content-layer">
            <table class="header-table">
                <tr>
                    <td style="width: 28%; text-align: left; vertical-align: middle;">
                        @if (!empty($logoLeftBase64))
                            <img src="data:image/jpeg;base64,{{ $logoLeftBase64 }}" style="height: 13.5mm;" alt="Genza Education">
                        @endif
                    </td>
                    <td style="width: 44%; text-align: center; vertical-align: middle;">
                        <div class="org-name">GENZA EDUCATION CENTER</div>
                        <div class="org-sub">Tanjung PHM Noor &bull; Program G-English</div>
                    </td>
                    <td style="width: 28%; text-align: right; vertical-align: middle;">
                        @if (!empty($logoRightBase64))
                            <img src="data:image/jpeg;base64,{{ $logoRightBase64 }}" style="height: 13mm;" alt="Genza English">
                        @endif
                        <div class="serial-no">{{ $serial }}</div>
                    </td>
                </tr>
            </table>

            <div class="title-wrap">
                <div class="cert-title">CERTIFICATE</div>
                <div class="cert-sub">OF PARTICIPATION</div>
                <div class="gold-divider"></div>
            </div>

            <div class="recipient-wrap">
                <div class="presented-text">Dengan bangga diberikan kepada / Proudly Presented to</div>
                <div class="student-name {{ $isLongName ? 'long' : '' }}">{{ $student->name }}</div>

                <div class="badges-row">
                    <span class="school-badge {{ $isInternal ? 'internal' : '' }}">{{ $schoolDisplay }}</span>
                    <span class="cat-badge">{{ $catDisplay }}</span>
                </div>
            </div>

            <div class="citation">
                Sebagai <span class="role-hl">Peserta (Participant)</span> atas partisipasi aktif dan semangat berkompetisi
                dalam ajang kompetisi bahasa Inggris <strong>G-ENGLISH BRAIN CHAMPION 2027</strong>
                bertema <em>&ldquo;One Mind, One Champion&rdquo;</em> yang diselenggarakan oleh
                <strong>Genza Education Center Tanjung PHM Noor</strong> pada tanggal
                <strong>12 Januari 2027</strong> di Kabupaten Tabalong.
            </div>

            <table class="footer-table">
                <tr>
                    <td class="sig-cell">
                        <div class="sig-date">&nbsp;</div>
                        <div class="sig-role">Mengetahui,</div>
                        <div class="sig-gap"></div>
                        <div class="sig-line"></div>
                        <div class="sig-name">{{ $settings['sig1_name'] }}</div>
                        <div class="sig-title">{{ $settings['sig1_title'] }}</div>
                    </td>

                    <td class="seal-cell">
                        <img src="data:image/svg+xml;base64,{{ $sealSvgBase64 }}" style="width: 27mm; height: 27mm;" alt="Official Seal">
                    </td>

                    <td class="sig-cell">
                        <div class="sig-date">{{ $settings['event_date'] }}</div>
                        <div class="sig-role">Panitia Pelaksana,</div>
                        <div class="sig-gap"></div>
                        <div class="sig-line"></div>
                        <div class="sig-name">{{ $settings['sig2_name'] }}</div>
                        <div class="sig-title">{{ $settings['sig2_title'] }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
@endforeach
</body>
</html>
