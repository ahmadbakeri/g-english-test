<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Semua Kartu Peserta Brain Champion (2 per A4)</title>
    <style>
        @page {
            margin: 10mm 10mm;
            size: A4 portrait;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            color: #0f172a;
        }
        .sheet {
            page-break-after: always;
        }
        .sheet:last-child {
            page-break-after: auto;
        }
        .cut-line {
            border-top: 1.5px dashed #94a3b8;
            margin: 8mm 0;
            text-align: center;
            position: relative;
        }
        .cut-label {
            font-size: 8px;
            color: #64748b;
            background: #ffffff;
            padding: 0 8px;
            position: relative;
            top: -6px;
        }
        .card-outer {
            border: 3.5px solid #0a4282;
            border-radius: 12px;
            overflow: hidden;
            width: 100%;
            box-sizing: border-box;
        }
        .card-header {
            background-color: #0a4282;
            color: #ffffff;
            padding: 10px 16px;
            border-bottom: 4px solid #fbb900;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .event-badge {
            display: inline-block;
            background-color: #fbb900;
            color: #0a4282;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 2px 8px;
            border-radius: 10px;
            letter-spacing: 0.4px;
        }
        .event-title {
            font-size: 17px;
            font-weight: bold;
            margin: 3px 0 1px 0;
            letter-spacing: 0.4px;
            color: #ffffff;
        }
        .event-tagline {
            font-size: 10px;
            font-weight: bold;
            color: #fbb900;
            margin: 0;
            letter-spacing: 0.8px;
        }
        .event-format {
            font-size: 8.5px;
            color: #dbeafe;
            margin-top: 2px;
        }
        .card-body {
            padding: 12px 16px;
        }
        .body-table {
            width: 100%;
            border-collapse: collapse;
        }
        .code-box {
            background-color: #f8fafc;
            border: 2px solid #0a4282;
            border-radius: 8px;
            padding: 8px 12px;
            margin-bottom: 10px;
        }
        .code-label {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.4px;
        }
        .code-value {
            font-size: 22px;
            font-weight: bold;
            color: #0a4282;
            letter-spacing: 1.2px;
            margin-top: 1px;
        }
        .grade-pill {
            display: inline-block;
            background-color: #fbb900;
            color: #0a4282;
            font-weight: bold;
            font-size: 11.5px;
            padding: 3px 10px;
            border-radius: 10px;
            float: right;
            margin-top: 3px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 4px 3px;
            font-size: 10.5px;
            border-bottom: 1px solid #e2e8f0;
        }
        .info-label {
            width: 35%;
            color: #64748b;
            font-weight: bold;
        }
        .info-val {
            color: #0f172a;
            font-weight: bold;
        }
        .qr-panel {
            text-align: center;
            border-left: 2px dashed #cbd5e1;
            padding-left: 12px;
            vertical-align: middle;
        }
        .qr-box {
            display: inline-block;
            padding: 6px;
            border: 2px solid #0a4282;
            border-radius: 8px;
            background: #ffffff;
        }
        .qr-caption {
            font-size: 8.5px;
            font-weight: bold;
            color: #0a4282;
            margin-top: 5px;
            text-transform: uppercase;
        }
        .card-footer {
            background-color: #f1f5f9;
            border-top: 1px solid #cbd5e1;
            padding: 7px 16px;
            font-size: 8.5px;
            color: #475569;
        }
    </style>
</head>
<body>
    @foreach(array_chunk($cards, 2) as $pair)
        <div class="sheet">
            @foreach($pair as $idx => $entry)
                @php
                    $student = $entry['student'];
                    $qrCodeBase64 = $entry['qrCodeBase64'];
                @endphp

                @if($idx === 1)
                    <div class="cut-line"><span class="cut-label">✂ POTONG DI GARIS INI ✂</span></div>
                @endif

                <div class="card-outer">
                    <div class="card-header">
                        <table class="header-table">
                            <tr>
                                <td>
                                    <span class="event-badge">Official Participant Pass &amp; Table Card</span>
                                    <div class="event-title">G-ENGLISH BRAIN CHAMPION</div>
                                    <div class="event-tagline">"ONE MIND, ONE CHAMPION"</div>
                                    <div class="event-format">Kompetisi Offline di Gedung &bull; Sistem Gugur (Whiteboard atau Kertas — Soal Dibacakan Langsung)</div>
                                </td>
                                <td style="text-align: right; vertical-align: top;">
                                    <div style="font-size: 10.5px; font-weight: bold; color: #fbb900;">GENZA ENGLISH CENTER</div>
                                    <div style="font-size: 8.5px; color: #dbeafe;">Tanjung PHM Noor</div>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="card-body">
                        <table class="body-table">
                            <tr>
                                <td style="width: 72%; padding-right: 12px; vertical-align: top;">
                                    <div class="code-box">
                                        <span class="grade-pill">{{ $student->class_name ?: 'Peserta' }}</span>
                                        <div class="code-label">Nomor / Kode Peserta Lomba</div>
                                        <div class="code-value">{{ $student->competition_code ?: $student->nis }}</div>
                                    </div>

                                    <table class="info-table">
                                        <tr>
                                            <td class="info-label">Nama Lengkap Peserta</td>
                                            <td class="info-val">: {{ $student->name }} ({{ $student->gender ?: 'L' }})</td>
                                        </tr>
                                        <tr>
                                            <td class="info-label">NISN</td>
                                            <td class="info-val">: {{ $student->nisn ?: '-' }}</td>
                                        </tr>
                                        @php
                                            $isInternalParticipant = strcasecmp(trim((string) $student->education_level), 'Internal') === 0;
                                            $schoolDisplay = $isInternalParticipant
                                                ? 'Internal Genza English' . ($student->school_name ? ' (' . $student->school_name . ')' : '')
                                                : ($student->school_name ?: '-');
                                            $levelDisplay = $isInternalParticipant
                                                ? 'Internal Genza English'
                                                : ($student->education_level ?: 'SD/SMP');
                                        @endphp
                                        <tr>
                                            <td class="info-label">Asal Sekolah</td>
                                            <td class="info-val">: {{ $schoolDisplay }}</td>
                                        </tr>
                                        <tr>
                                            <td class="info-label">Kategori &amp; Jenjang</td>
                                            <td class="info-val">: {{ $student->class_name ?: '-' }} ({{ $levelDisplay }})</td>
                                        </tr>
                                        <tr>
                                            <td class="info-label">Orang Tua / Pendamping</td>
                                            <td class="info-val">: {{ $student->parent_name ?: '-' }} ({{ $student->parent_phone ?: '-' }})</td>
                                        </tr>
                                    </table>
                                </td>

                                <td class="qr-panel" style="width: 28%;">
                                    <div class="qr-box">
                                        <img src="data:image/svg+xml;base64,{{ $qrCodeBase64 }}" width="110" height="110" alt="QR Check-in">
                                    </div>
                                    <div class="qr-caption">Scan Check-In Gedung</div>
                                    <div style="font-size: 7.5px; color: #64748b; margin-top: 3px;">
                                        Tunjukkan kartu ini di meja registrasi ulang sebelum memasuki arena lomba.
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="card-footer">
                        <strong>Catatan Arena:</strong> Peserta wajib hadir 30 menit sebelum babak dimulai. Kompetisi dilaksanakan secara <strong>OFFLINE</strong> menggunakan sistem gugur di gedung (jawaban ditulis pada Whiteboard atau Kertas saat soal dibacakan langsung).
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>
