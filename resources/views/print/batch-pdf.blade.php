<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Batch {{ $batch->batch_number }} - KTA FSPMI</title>
    <style>
        /*
        |--------------------------------------------------------------------------
        | A4 LANDSCAPE - 10 KARTU PER HALAMAN
        |--------------------------------------------------------------------------
        | Ukuran fisik kartu : 56,5mm x 88mm
        | Grid               : 5 kolom x 2 baris (5 depan + 5 belakang)
        | Kertas             : A4 landscape 297mm x 210mm
        | Margin luar        : ~5mm di semua sisi
        |
        | 5 kolom : 5 x 56,5mm + 4 x 1,1mm = 286,9mm  -> sisa 10,1mm (5,05mm tiap sisi)
        | 2 baris : 2 x 88mm + interval 23,9mm = 199,9mm -> sisa 10,1mm (5,05mm atas/bawah)
        |--------------------------------------------------------------------------
        */
        @page {
            size: A4 landscape;
            margin: 0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 297mm;
            height: 210mm;
            margin: 0;
            padding: 0;
            background: #fff;
            font-family: Arial, Helvetica, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page {
            position: relative;
            width: 297mm;
            height: 210mm;
            overflow: hidden;
            page-break-after: always;
        }

        .page:last-child {
            page-break-after: auto;
        }

        .kta-card {
            position: relative;
            width: 56.5mm;
            height: 88mm;
            margin: 0;
            padding: 0;
            overflow: hidden;
            font-family: Arial, Helvetica, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .kta-bg-image {
            position: absolute;
            left: 0;
            top: 0;
            width: 56.5mm;
            height: 88mm;
            z-index: 0;
        }

        .kta-data-layer {
            position: absolute;
            left: 0;
            top: 0;
            width: 56.5mm;
            height: 88mm;
            z-index: 1;
        }

        .kta-field {
            position: absolute;
            font-weight: bold !important;
            color: #000;
            white-space: nowrap;
            overflow: hidden;
        }

        .kta-field-alamat {
            white-space: normal;
            word-break: break-word;
            line-height: 1.3;
        }

        .kta-field-small {
            font-weight: 400;
        }

        .kta-field-center {
            text-align: center;
            white-space: normal;
        }

        .kta-field-center br {
            display: block;
            content: "";
            margin-top: 1px;
        }

        .kta-field-label {
            font-weight: 700;
            color: #000;
            text-align: right;
        }

        .kta-signature {
            position: absolute;
            object-fit: contain;
            opacity: .95;
        }

        .kta-seal {
            position: absolute;
            object-fit: contain;
            opacity: .95;
        }

        .kta-photo {
            position: absolute;
            overflow: hidden;
        }

        .kta-photo img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Auto-fit (no-JS fallback): smaller default font di template sudah cukup */
        .kta-field-autofit {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: clip;
            transform-origin: left center;
            line-height: 1;
        }

        .kta-field-autofit-center {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: clip;
            transform-origin: center center;
            line-height: 1;
            text-align: center;
        }

        @media print {
            .kta-card {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | MIRROR OUTPUT (khusus kebutuhan cetak tertentu)
        |--------------------------------------------------------------------------
        | Seluruh halaman dicerminkan kiri-kanan (mirror) mengelilingi sumbu
        | vertikal tengah halaman. Urutan kartu otomatis terbalik secara visual,
        | persis seperti opsi "Mirror Image" pada driver printer.
        | DomPDF 3.x mendukung CSS transform scaleX().
        |--------------------------------------------------------------------------
        */
        .page-mirror {
            transform: scaleX(-1);
            -webkit-transform: scaleX(-1);
            transform-origin: center center;
            -webkit-transform-origin: center center;
        }

        /*
        |--------------------------------------------------------------------------
        | FLIP VERTIKAL BARIS BAWAH (hanya mode MIRROR)
        |--------------------------------------------------------------------------
        | Baris bawah (sisi belakang KTA) di-rotate 180° (scaleX(-1) scaleY(-1)).
        | Karena berada di dalam scope page-mirror (scaleX(-1)), komposisinya
        | menghasilkan flip VERTIKAL murni (scaleY(-1)) — persis mirror ke air:
        | teks terbaca upside-down, urutan kiri-kanan tidak berubah.
        |--------------------------------------------------------------------------
        */
        .row-flip-y {
            transform: scaleX(-1) scaleY(-1);
            -webkit-transform: scaleX(-1) scaleY(-1);
            transform-origin: center center;
            -webkit-transform-origin: center center;
        }
    </style>
</head>
<body>

@php
    $isPdf = true;
    $mirror = $mirror ?? false;

    /*
    |--------------------------------------------------------------------------
    | GEOMETRI HALAMAN & KARTU (mm)
    |--------------------------------------------------------------------------
    | Semua posisi memakai satuan fisik mm agar hasil cetak 1:1.
    | Margin luar dibuat sama ~5mm di keempat sisi: lebar grid kolom
    | menentukan margin horizontal, lalu sisa tinggi halaman dipakai sebagai
    | interval antar-baris (depan <-> belakang) sehingga margin atas/bawah
    | sama dengan margin kiri/kanan.
    */
    $contentWidth  = 297;   // lebar halaman A4 landscape
    $contentHeight = 210;   // tinggi halaman A4 landscape

    $cardWidth  = 56.5;
    $cardHeight = 88.0;
    $columnGap  = 1.1;

    $gridWidth = (5 * $cardWidth) + (4 * $columnGap);   // 286.9mm

    // Margin horizontal (kiri/kanan) -> dipakai juga untuk atas/bawah
    $outerMargin = ($contentWidth - $gridWidth) / 2;    // 5.05mm

    // Interval antar-baris = sisa tinggi setelah 2 kartu + margin atas/bawah
    $rowGap = $contentHeight - (2 * $cardHeight) - (2 * $outerMargin); // 23.9mm

    $gridLeft = $outerMargin;                           // 5.05mm
    $gridTop  = $outerMargin;                           // 5.05mm

    $columnStep = $cardWidth + $columnGap;              // 57.6mm
    $frontTop   = $gridTop;
    $backTop    = $gridTop + $cardHeight + $rowGap;     // 116.95mm

    // Desain internal kartu dikalibrasi untuk 54mm x 85,6mm.
    // Skala non-uniform ini memetakan seluruh posisi/ukuran field agar pas
    // dengan ukuran fisik baru 56,5mm x 88mm tanpa mengubah desain.
    $cardScaleX = $cardWidth / 54;      // 1.04630
    $cardScaleY = $cardHeight / 85.6;   // 1.02804
@endphp

{{-- 10 kartu per page: baris 1 = 5 depan, baris 2 = 5 belakang --}}
@foreach($members->chunk(5) as $pageIndex => $pageMembers)
@php $pageMembersArray = $pageMembers->values()->all(); @endphp
<div class="page{{ $mirror ? ' page-mirror' : '' }}">

    {{-- ROW 1: 5 KTA DEPAN berjejer horizontal --}}
    @foreach([0, 1, 2, 3, 4] as $i)
        @if(isset($pageMembersArray[$i]))
            @php
                $kta = $pageMembersArray[$i];
                $member = $kta['member'];
                $ketua = $kta['ketua'];
                $sekretaris = $kta['sekretaris'];
                $ttd_ketua_path = $kta['ttd_ketua_path'] ?? null;
                $ttd_sekretaris_path = $kta['ttd_sekretaris_path'] ?? null;
                $foto_path = $kta['foto_path'] ?? null;
                $stempel_path = $kta['stempel_path'] ?? null;
                $side = 'front';
            @endphp
            <div style="position:absolute; left:{{ round($gridLeft + $i * $columnStep, 3) }}mm; top:{{ round($frontTop, 3) }}mm;">
                @include('print.partials.kta-card-v2', [
                    'cardScaleX' => $cardScaleX,
                    'cardScaleY' => $cardScaleY,
                ])
            </div>
        @endif
    @endforeach

    {{-- ROW 2: 5 KTA BELAKANG berjejer horizontal (di-flip atas-bawah saat mode mirror) --}}
    @foreach([0, 1, 2, 3, 4] as $i)
        @if(isset($pageMembersArray[$i]))
            @php
                $kta = $pageMembersArray[$i];
                $member = $kta['member'];
                $ketua = $kta['ketua'];
                $sekretaris = $kta['sekretaris'];
                $ttd_ketua_path = $kta['ttd_ketua_path'] ?? null;
                $ttd_sekretaris_path = $kta['ttd_sekretaris_path'] ?? null;
                $foto_path = $kta['foto_path'] ?? null;
                $stempel_path = $kta['stempel_path'] ?? null;
                $side = 'back';
            @endphp
            <div class="{{ $mirror ? 'row-flip-y' : '' }}" style="position:absolute; left:{{ round($gridLeft + $i * $columnStep, 3) }}mm; top:{{ round($backTop, 3) }}mm;">
                @include('print.partials.kta-card-v2', [
                    'cardScaleX' => $cardScaleX,
                    'cardScaleY' => $cardScaleY,
                ])
            </div>
        @endif
    @endforeach

</div>
@endforeach

</body>
</html>
