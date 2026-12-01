<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $rejection->rejection_number }} - Surat Pernyataan Penolakan Responden</title>
    <style>
        @page {
            margin: 1.5cm 2cm 1.5cm 2cm;
            size: A4 portrait;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10.5pt;
            line-height: 1.45;
            color: #000;
        }

        .header-kop {
            text-align: center;
            border-bottom: 2.5px double #000;
            padding-bottom: 8px;
            margin-bottom: 18px;
        }

        .header-kop .instansi {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .header-kop .satker {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .header-kop .alamat {
            font-size: 8.5pt;
            color: #333;
            line-height: 1.3;
        }

        .title-doc {
            text-align: center;
            font-weight: bold;
            font-size: 11.5pt;
            text-transform: uppercase;
            text-decoration: underline;
            margin-bottom: 3px;
        }

        .nomor-doc {
            text-align: center;
            font-size: 10pt;
            margin-bottom: 18px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 14px 0;
            font-size: 10.5pt;
        }

        .data-table td {
            vertical-align: top;
            padding: 2.5px 0;
            line-height: 1.35;
        }

        .box-pernyataan {
            border: 1px solid #333;
            background-color: #fafafa;
            padding: 10px 14px;
            margin: 12px 0;
            border-radius: 4px;
            line-height: 1.4;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
            page-break-inside: avoid;
        }

        .signature-table td {
            vertical-align: top;
            text-align: center;
            font-size: 10pt;
            line-height: 1.35;
            padding: 0 8px;
        }

        .signature-space {
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .signature-img {
            max-height: 60px;
            max-width: 140px;
        }
    </style>
</head>
<body>
    <!-- KOP RESMI BPS -->
    <div class="header-kop">
        <div class="instansi">BADAN PUSAT STATISTIK</div>
        <div class="satker">KABUPATEN KOLAKA UTARA</div>
        <div class="alamat">
            Jalan Protokol Poros DPRD, Kompleks Perkantoran Pemerintah Daerah, Kec. Lasusua, Kab. Kolaka Utara<br>
            Provinsi Sulawesi Tenggara &bull; Laman: kolakautarakab.bps.go.id &bull; Posel: bps7408@bps.go.id
        </div>
    </div>

    <!-- JUDUL DAN NOMOR SURAT -->
    <div class="title-doc">SURAT PERNYATAAN PENOLAKAN RESPONDEN</div>
    <div class="nomor-doc">Nomor: {{ $rejection->rejection_number }}</div>

    <!-- PEMBUKA -->
    <p style="text-align: justify; margin-bottom: 10px;">
        Pada hari ini, <strong>{{ \Carbon\Carbon::parse($rejection->rejection_date)->locale('id')->isoFormat('dddd') }}</strong> tanggal <strong>{{ \Carbon\Carbon::parse($rejection->rejection_date)->locale('id')->isoFormat('D MMMM Y') }}</strong>, bertempat di wilayah tugas pencacahan Badan Pusat Statistik Kabupaten Kolaka Utara, yang bertanda tangan di bawah ini:
    </p>

    <!-- DATA RESPONDEN -->
    <table class="data-table">
        <tr>
            <td style="width: 4%;">1.</td>
            <td style="width: 32%;">Nama Kepala Keluarga (KRT)</td>
            <td style="width: 3%;">:</td>
            <td style="width: 61%;"><strong>{{ $rejection->respondent?->family_head_name ?? $rejection->respondent?->name ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td>2.</td>
            <td>Nama Pemberi Informasi / Responden</td>
            <td>:</td>
            <td>{{ $rejection->respondent?->informant_name ?? $rejection->respondent?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>3.</td>
            <td>Status Hubungan dalam Keluarga</td>
            <td>:</td>
            <td>{{ $rejection->respondent?->respondent_status ?? 'Kepala Keluarga (KRT)' }}</td>
        </tr>
        <tr>
            <td>4.</td>
            <td>Alamat Lengkap</td>
            <td>:</td>
            <td>{{ $rejection->respondent?->address ?? '-' }}</td>
        </tr>
        <tr>
            <td>5.</td>
            <td>Kecamatan / Wilayah</td>
            <td>:</td>
            <td>{{ $rejection->respondent?->district ?? 'Kolaka Utara' }}</td>
        </tr>
        <tr>
            <td>6.</td>
            <td>Kegiatan Sensus / Survei BPS</td>
            <td>:</td>
            <td><strong>{{ $rejection->assignment ? $rejection->assignment->title : ($rejection->respondent?->purpose ?? 'Pendataan Lapangan BPS') }}</strong></td>
        </tr>
        <tr>
            <td>7.</td>
            <td>Petugas Lapangan yang Bertugas</td>
            <td>:</td>
            <td>{{ $rejection->officer ? $rejection->officer->name : '-' }} @if($rejection->officer && $rejection->officer->nip_nik)(NIP/ID: {{ $rejection->officer->nip_nik }})@endif</td>
        </tr>
    </table>

    <!-- PERNYATAAN PENOLAKAN -->
    <p style="text-align: justify; margin-bottom: 6px;">
        Menyatakan dengan sesungguhnya bahwa saya <strong>MENOLAK / TIDAK BERSEDIA</strong> untuk didata dan memberikan keterangan/informasi dalam pelaksanaan kegiatan sensus/survei yang diselenggarakan oleh Badan Pusat Statistik Kabupaten Kolaka Utara, dengan alasan sebagai berikut:
    </p>

    <div class="box-pernyataan">
        <div style="font-weight: bold; color: #b91c1c; margin-bottom: 4px;">
            Alasan Penolakan: {{ $rejection->reason }}
        </div>
        <div style="font-size: 9.5pt; color: #222;">
            <strong>Uraian / Kronologi Lapangan:</strong><br>
            {{ $rejection->notes ?: 'Responden menyatakan secara tegas tidak bersedia menerima kunjungan dan tidak bersedia memberikan keterangan data kepada petugas pencacah lapangan.' }}
        </div>
    </div>

    @if($rejection->signer_type === 'witness')
        <p style="font-size: 9pt; color: #555; font-style: italic; margin-top: 4px; margin-bottom: 10px;">
            * Catatan: Responden menolak menandatangani surat pernyataan penolakan secara langsung. Dokumen ini disaksikan dan ditandatangani oleh Aparat Desa / Tokoh Masyarakat setempat sebagai bukti sah penolakan lapangan.
        </p>
    @endif

    <p style="text-align: justify; margin-top: 8px; margin-bottom: 12px;">
        Demikian Surat Pernyataan Penolakan ini dibuat dengan sadar dan sebenar-benarnya untuk dipergunakan sebagai dokumen pertanggungjawaban penggantian sampel (non-response replacement) sesuai SOP Badan Pusat Statistik.
    </p>

    <!-- TANDA TANGAN YANG MEMBUAT PERNYATAAN (RESPONDEN) -->
    <table class="signature-table" style="width: 100%; margin-top: 35px;">
        <tr>
            <td style="width: 50%;"></td>
            <td style="width: 50%; text-align: center;">
                {{ $rejection->respondent?->district ?? 'Lasusua' }}, {{ \Carbon\Carbon::parse($rejection->rejection_date)->locale('id')->isoFormat('D MMMM Y') }}<br>
                @if($rejection->signer_type === 'witness')
                    Saksi Aparat / Tokoh Masyarakat,<br>
                @else
                    Yang Membuat Pernyataan,<br>
                @endif
                <div class="signature-space">
                    @if($rejection->signature_path && file_exists(public_path('storage/' . $rejection->signature_path)))
                        <img src="{{ public_path('storage/' . $rejection->signature_path) }}" class="signature-img" alt="TTD Responden">
                    @elseif($rejection->signature_path && str_starts_with($rejection->signature_path, 'data:image'))
                        <img src="{{ $rejection->signature_path }}" class="signature-img" alt="TTD Responden">
                    @else
                        <br><br><br>
                    @endif
                </div>
                <strong>
                    @if($rejection->signer_type === 'witness')
                        {{ $rejection->witness_name ?: 'Aparat Desa / Saksi' }}
                    @else
                        {{ $rejection->respondent?->informant_name ?? $rejection->respondent?->name ?? 'Responden' }}
                    @endif
                </strong><br>
                <span style="font-size: 8.5pt;">
                    @if($rejection->signer_type === 'witness')
                        {{ $rejection->witness_position ?: 'Saksi Lapangan' }}
                    @else
                        Responden / Kepala Keluarga (KRT)
                    @endif
                </span>
            </td>
        </tr>
    </table>
</body>
</html>
