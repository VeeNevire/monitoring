{{--
    Mesin press bergaya objek solid: badan terang bergaris navy, terbaca di atas latar putih maupun panel navy.
    $kode, $counter, $lampu (merah|kuning|hijau), $jalan (bool), $interaktif (bool: garis penunjuk & sapuan pindai).
--}}
@php
    $interaktif = $interaktif ?? false;
    $titik = [
        'motor' => [[312, 22], [420, 18]],
        'hidrolik' => [[236, 190], [52, 214]],
        'dies' => [[305, 362], [418, 352]],
        'counter' => [[508, 247], [566, 196]],
    ];
    $isiLampu = ['merah' => 'fill-andon-merah', 'kuning' => 'fill-andon-kuning', 'hijau' => 'fill-andon-hijau'];
@endphp
<svg viewBox="0 0 600 520" class="relative block h-auto w-full" aria-hidden="true" fill="none" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round" data-mesin-press>
    <defs>
        <linearGradient id="jejak-pindai" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#7fa3ee" stop-opacity="0" />
            <stop offset="1" stop-color="#7fa3ee" stop-opacity="0.28" />
        </linearGradient>
    </defs>

    {{-- Lantai, arsiran, dan garis ukur --}}
    <ellipse cx="270" cy="472" rx="190" ry="10" class="fill-black/30" stroke="none" />
    <line x1="30" y1="470" x2="590" y2="470" class="stroke-white/40" />
    @foreach (range(0, 27) as $i)
        <line x1="{{ 44 + $i * 20 }}" y1="471" x2="{{ 34 + $i * 20 }}" y2="481" class="stroke-white/15" stroke-width="1" />
    @endforeach
    <g class="stroke-white/35" stroke-width="1">
        <line x1="120" y1="476" x2="120" y2="506" />
        <line x1="400" y1="476" x2="400" y2="506" />
        <line x1="120" y1="500" x2="400" y2="500" />
        <polyline points="128,496 120,500 128,504" />
        <polyline points="392,496 400,500 392,504" />
    </g>
    <text x="260" y="494" text-anchor="middle" font-size="11" class="angka fill-white/60" stroke="none">2800 mm</text>

    {{-- Sabuk motor ke roda gila --}}
    <g class="stroke-tinta" stroke-width="2.5">
        <line x1="250" y1="31" x2="104" y2="72" />
        <line x1="250" y1="53" x2="104" y2="152" />
    </g>

    {{-- Kolom --}}
    <g class="stroke-tinta">
        <path d="M190 150 L200 144 L200 398 L190 404 Z" class="fill-badan-2" />
        <path d="M370 150 L380 144 L380 398 L370 404 Z" class="fill-badan-2" />
        <rect x="150" y="150" width="40" height="254" class="fill-badan" />
        <rect x="330" y="150" width="40" height="254" class="fill-badan" />
        <line x1="158" y1="160" x2="158" y2="396" class="stroke-white" stroke-width="3" />
        <line x1="338" y1="160" x2="338" y2="396" class="stroke-white" stroke-width="3" />
    </g>

    {{-- Alas --}}
    <g class="stroke-tinta">
        <path d="M120 420 L144 404 L424 404 L400 420 Z" class="fill-white" />
        <path d="M400 420 L424 404 L424 454 L400 470 Z" class="fill-badan-2" />
        <rect x="120" y="420" width="280" height="50" class="fill-badan" />
        <line x1="120" y1="434" x2="400" y2="434" stroke-width="1" />
        <circle cx="140" cy="452" r="5" class="fill-white" />
        <circle cx="380" cy="452" r="5" class="fill-white" />
    </g>

    {{-- Ram + dies atas (bergerak) --}}
    <g @class(['ram-jalan' => $jalan]) data-ram>
        <rect x="254" y="150" width="12" height="68" class="fill-white stroke-tinta" />
        <g class="stroke-tinta" stroke-width="1.5" data-bagian="dies">
            <rect x="195" y="215" width="130" height="50" rx="2" class="fill-badan" />
            <rect x="195" y="215" width="130" height="10" rx="2" class="fill-white" />
            <circle cx="212" cy="240" r="4" class="fill-white" />
            <circle cx="308" cy="240" r="4" class="fill-white" />
            <rect x="215" y="265" width="90" height="16" class="fill-badan-2" />
        </g>
    </g>

    {{-- Crown --}}
    <g class="stroke-tinta">
        <path d="M120 80 L144 64 L424 64 L400 80 Z" class="fill-white" />
        <path d="M400 80 L424 64 L424 134 L400 150 Z" class="fill-badan-2" />
        <rect x="120" y="80" width="280" height="70" class="fill-badan" />
        <line x1="120" y1="138" x2="400" y2="138" stroke-width="1" />
        <rect x="300" y="96" width="84" height="30" rx="4" class="fill-tinta" />
        <text x="342" y="116" text-anchor="middle" font-size="13" font-weight="800" class="fill-white" stroke="none" style="font-stretch: 125%" data-kode>{{ $kode }}</text>
    </g>

    {{-- Silinder hidrolik --}}
    <g class="stroke-tinta" stroke-width="1.5" data-bagian="hidrolik">
        <rect x="230" y="150" width="60" height="10" class="fill-badan-2" />
        <rect x="236" y="160" width="48" height="58" rx="4" class="fill-badan" />
        <rect x="242" y="164" width="8" height="50" rx="3" class="fill-white" stroke="none" />
        <rect x="284" y="176" width="9" height="9" class="fill-badan-2" />
    </g>

    {{-- Motor penggerak --}}
    <g class="stroke-tinta" stroke-width="1.5" data-bagian="motor">
        <rect x="272" y="62" width="14" height="6" class="fill-badan-2" />
        <rect x="338" y="62" width="14" height="6" class="fill-badan-2" />
        <rect x="262" y="22" width="100" height="40" rx="8" class="fill-badan" data-motor />
        @foreach (range(0, 9) as $i)
            <line x1="{{ 276 + $i * 8 }}" y1="28" x2="{{ 276 + $i * 8 }}" y2="56" stroke-width="1" />
        @endforeach
        <rect x="362" y="28" width="10" height="28" rx="3" class="fill-badan-2" />
        <line x1="250" y1="42" x2="262" y2="42" />
        <circle cx="250" cy="42" r="12" class="fill-white" />
    </g>

    {{-- Roda gila --}}
    <g @class(['roda-gila stroke-tinta', 'roda-jalan' => $jalan]) data-roda>
        <circle cx="104" cy="112" r="40" class="fill-badan" />
        <circle cx="104" cy="112" r="33" class="fill-white" />
        <circle cx="104" cy="112" r="10" class="fill-badan-2" />
        @foreach ([0, 72, 144, 216, 288] as $sudut)
            @php $r = deg2rad($sudut); @endphp
            <line x1="{{ round(104 + cos($r) * 10, 2) }}" y1="{{ round(112 + sin($r) * 10, 2) }}" x2="{{ round(104 + cos($r) * 33, 2) }}" y2="{{ round(112 + sin($r) * 33, 2) }}" stroke-width="3" />
        @endforeach
    </g>

    {{-- Dies bawah, benda kerja, bolster --}}
    <g class="stroke-tinta" stroke-width="1.5" data-bagian="dies">
        <rect x="225" y="348" width="70" height="6" class="fill-sinyal-muda" />
        <rect x="215" y="354" width="90" height="20" class="fill-badan-2" />
    </g>
    <g class="stroke-tinta">
        <rect x="200" y="374" width="120" height="14" class="fill-badan" />
        <rect x="180" y="388" width="160" height="16" class="fill-white" />
    </g>

    {{-- Kabel panel ke mesin --}}
    <path d="M440 296 C 408 296 400 330 370 330" class="stroke-white/50" stroke-width="2" />

    {{-- Tiang, panel kontrol, menara andon --}}
    <g class="stroke-tinta">
        <rect x="477" y="310" width="6" height="160" class="fill-badan" />
        <rect x="458" y="464" width="44" height="6" class="fill-badan-2" />
        <rect x="478" y="204" width="4" height="18" class="fill-badan" />
        <g class="stroke-tinta" stroke-width="1.5" data-bagian="counter">
            <rect x="440" y="222" width="80" height="88" rx="6" class="fill-badan" />
            <rect x="450" y="234" width="60" height="26" rx="3" class="fill-tinta" />
            <circle cx="462" cy="286" r="7" class="fill-white" />
            <circle cx="484" cy="286" r="7" class="fill-white" />
            <circle cx="506" cy="286" r="8" class="fill-tinta" />
        </g>
        <text x="504" y="252" text-anchor="end" font-size="13" font-weight="600" class="angka fill-white" stroke="none" data-counter>{{ $counter }}</text>
        <rect x="468" y="144" width="24" height="6" rx="2" class="fill-tinta" />
        @foreach (['merah' => 150, 'kuning' => 168, 'hijau' => 186] as $warna => $y)
            <rect x="466" y="{{ $y }}" width="28" height="18" rx="2" class="{{ $lampu === $warna ? $isiLampu[$warna] : 'fill-badan' }}" data-lampu="{{ $warna }}" />
        @endforeach
    </g>

    @if ($interaktif)
        {{-- Garis penunjuk ke titik inspeksi --}}
        <g class="opacity-0 transition-opacity duration-400" data-penunjuk>
            @foreach ($titik as $id => [$anchor, $balon])
                <g class="fill-penunjuk stroke-penunjuk" data-garis-penunjuk="{{ $id }}">
                    <line x1="{{ $anchor[0] }}" y1="{{ $anchor[1] }}" x2="{{ $balon[0] }}" y2="{{ $balon[1] }}" stroke-width="1.25" />
                    <circle cx="{{ $anchor[0] }}" cy="{{ $anchor[1] }}" r="3.5" stroke-width="0" />
                </g>
            @endforeach
        </g>

        {{-- Sapuan pemindai saat halaman dimuat --}}
        <g class="sapuan-pindai" data-sapuan>
            <rect x="20" y="-56" width="560" height="56" fill="url(#jejak-pindai)" stroke="none" />
            <rect x="20" y="0" width="560" height="2" class="fill-penunjuk" stroke="none" />
        </g>
    @endif
</svg>
