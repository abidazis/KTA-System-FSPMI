@extends('layouts.app')

@prepend('styles')
<style>
/*
|--------------------------------------------------------------------------
| PREVIEW PAGE - 5 ANGGOTA PER PAGE (KERTAS 20 x 30 cm LANDSCAPE)
| Halaman 300 x 200mm: 5 kolom x 2 baris kartu
| Baris atas: DEPAN · Baris bawah: BELAKANG
|--------------------------------------------------------------------------
*/

.preview-container {
    background: #fff;
    padding: 1rem;
    margin-bottom: 2rem;
}

.info-banner {
    background: #dbeafe;
    padding: 1rem;
    border-radius: 0.5rem;
    margin-bottom: 1.5rem;
    font-size: 0.875rem;
}

.page-wrapper {
    display: flex;
    justify-content: center;
    margin-bottom: 2rem;
    max-width: 100%;
}

/* Di layar kecil, halaman 20 x 30 cm tidak diperkecil agar tetap akurat cetak;
   pengguna dapat menggeser secara horizontal. */
@media (max-width: 1180px) {
    .page-wrapper {
        justify-content: flex-start;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 0.5rem;
    }
    .preview-page { flex-shrink: 0; }
}

.preview-page {
    width: 300mm;
    height: 200mm;
    position: relative;
    background: #fff;
    box-shadow: 0 4px 16px rgba(0,0,0,.12);
    border-radius: 4px;
    overflow: hidden;
    box-sizing: border-box;
}

.kta-card {
    position: relative;
    width: 56.5mm;
    height: 88mm;
    overflow: hidden;
    font-family: Arial, Helvetica, sans-serif;
    -webkit-print-color-adjust: exact;
    box-sizing: border-box;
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

/*
|--------------------------------------------------------------------------
| AUTO-FIT untuk NAMA & NIK yang panjang (front side)
|--------------------------------------------------------------------------
*/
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

</style>
@endprepend

@prepend('scripts')
<script>
(function () {
    function fitField(el) {
        if (!el || !el.scrollWidth || !el.clientWidth) return;
        var overflow = el.scrollWidth - el.clientWidth;
        if (overflow > 0.5) {
            var ratio = el.clientWidth / el.scrollWidth;
            if (ratio < 0.6) ratio = 0.6;
            el.style.transform = 'scaleX(' + ratio.toFixed(3) + ')';
        }
    }
    function fitAll() {
        var nodes = document.querySelectorAll('[data-autofit="true"]');
        for (var i = 0; i < nodes.length; i++) fitField(nodes[i]);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fitAll);
    } else {
        fitAll();
    }
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitAll);
    window.addEventListener('load', fitAll);
})();
</script>
@endprepend

@section('title', 'Preview Batch Cetak')
@section('header', 'Preview Batch Cetak')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Preview Batch ({{ $count }} KTA)</h3>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <a href="{{ route('print.index') }}" class="btn btn-sm btn-outline">Kembali</a>
        </div>
    </div>

    <div class="info-banner">
        <strong>Format Cetak:</strong>
        <ul style="margin:0.5rem 0 0 1.5rem;">
            <li>Kertas 20 × 30 cm (landscape 300 × 200 mm) — <strong>5 anggota per halaman</strong> (5 depan + 5 belakang)</li>
            <li>Ukuran fisik kartu: <strong>56,5 × 88 mm</strong></li>
            <li>Baris atas: <strong>DEPAN</strong> · Baris bawah: <strong>BELAKANG</strong></li>
            <li>Cetak dengan ukuran <strong>Actual Size / 100%</strong></li>
        </ul>
    </div>

    @php
        $isPdf = false;

        // Geometri halaman (mm) — sama dengan PDF: halaman 300 x 200mm (landscape),
        // kartu 56,5 x 88mm, margin luar 4mm di semua sisi.
        $previewCardW = 56.5;
        $previewCardH = 88.0;
        $previewOuter = 4;
        $previewGapX  = (300 - (2 * $previewOuter) - (5 * $previewCardW)) / 4; // 2,375mm
        $previewStep  = $previewCardW + $previewGapX;                          // 58,875mm
        $previewLeft  = $previewOuter;
        $previewTop   = $previewOuter;
        $previewGapY  = 200 - (2 * $previewOuter) - (2 * $previewCardH);        // 16mm
        $previewBackTop = $previewTop + $previewCardH + $previewGapY;          // 108mm

        $cardScaleX = 56.5 / 54;
        $cardScaleY = 88 / 85.6;
    @endphp

    {{-- 5 anggota per page: row 1 front + row 2 back (kanvas diputar 90°) --}}
    @foreach($members->chunk(5) as $pageIndex => $pageMembers)
        @php $pageMembersArray = $pageMembers->values()->all(); @endphp
        <div class="page-wrapper" id="page-{{ $pageIndex + 1 }}" style="margin-bottom:2rem;">
            <div class="preview-page">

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
                        <div style="position:absolute; left:{{ round($previewLeft + $i * $previewStep, 3) }}mm; top:{{ round($previewTop, 3) }}mm;">
                            @include('print.partials.kta-card-v2', [
                                'cardScaleX' => $cardScaleX,
                                'cardScaleY' => $cardScaleY,
                            ])
                        </div>
                    @endif
                @endforeach

                {{-- ROW 2: 5 KTA BELAKANG berjejer horizontal --}}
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
                        <div style="position:absolute; left:{{ round($previewLeft + $i * $previewStep, 3) }}mm; top:{{ round($previewBackTop, 3) }}mm;">
                            @include('print.partials.kta-card-v2', [
                                'cardScaleX' => $cardScaleX,
                                'cardScaleY' => $cardScaleY,
                            ])
                        </div>
                    @endif
                @endforeach

            </div>
        </div>
    @endforeach

    @php
        // Get member IDs from request
        $memberIds = [];
        if (request()->has('member_ids')) {
            $ids = request()->member_ids;
            if (is_array($ids)) {
                $memberIds = array_map('intval', $ids);
            } elseif (is_string($ids)) {
                $memberIds = array_map('intval', explode(',', $ids));
            }
        }
    @endphp

    <form action="{{ route('print.store') }}" method="POST">
        @csrf
        @foreach($memberIds as $id)
        <input type="hidden" name="member_ids[]" value="{{ $id }}">
        @endforeach
        <div style="display:flex;gap:1rem;margin-top:1rem;flex-wrap:wrap;">
            <a href="{{ route('print.create') }}" class="btn btn-outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Pilih Ulang
            </a>
            <button type="submit" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="12" y1="18" x2="12" y2="12"></line><line x1="9" y1="15" x2="15" y2="15"></line></svg>
                Buat Batch Cetak
            </button>
        </div>
    </form>
</div>
@endsection
