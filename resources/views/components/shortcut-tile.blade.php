{{--
  Ubin pintasan berwarna (gaya halaman "Pintasan" aplikasi ATR/BPN): kartu
  berwarna dengan judul di kiri atas dan ikon besar samar di kanan bawah,
  keterangan singkat di bawah kartu.
  <x-shortcut-tile label="Hak Milik" caption="12 berkas" icon="ni ni-tag" :tone="0" href="..." />
  `tone` memilih warna dari palet (berputar), supaya deretan ubin selalu beragam.
  Kelas warna ditulis utuh agar terdeteksi Tailwind saat build.
--}}
@props([
  'label',
  'href',
  'icon' => 'ni ni-app',
  'caption' => null,
  'tone' => 0,
])

@php
  $tones = [
    'bg-[#7c4dff]', 'bg-[#f97316]', 'bg-[#ef4444]', 'bg-[#e0559f]',
    'bg-[#0891b2]', 'bg-[#16a34a]', 'bg-[#5b21b6]', 'bg-[#d97706]',
    'bg-[#0284c7]', 'bg-[#be123c]',
  ];
  $color = $tones[$tone % count($tones)];
@endphp

<a href="{{ $href }}" data-shortcut-tile class="group flex flex-col min-w-0 h-full focus:outline-none">
  <div class="relative h-32 sm:h-36 overflow-hidden rounded-2xl p-4 shadow-md transition-all duration-200 group-hover:-translate-y-1 group-hover:shadow-xl group-focus-visible:ring-4 group-focus-visible:ring-blue-500/40 {{ $color }}">
    <h6 class="relative z-10 mb-0 max-w-[75%] text-base font-bold leading-tight text-white break-words">{{ $label }}</h6>
    <i class="{{ $icon }} absolute -bottom-3 -right-2 text-8xl leading-none text-white/25 transition-transform duration-200 group-hover:scale-110" aria-hidden="true"></i>
  </div>
  @if ($caption)
    <span class="px-1 mt-2 text-sm font-semibold leading-tight break-words dark:text-white text-slate-700">{{ $caption }}</span>
  @endif
</a>
