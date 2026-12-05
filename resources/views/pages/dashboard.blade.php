@extends('layouts.app')

@section('title', 'Dashboard')
@section('page', 'dashboard')

@section('content')
  <div class="relative flex flex-col min-w-0 mb-6 break-words bg-white border-0 shadow-xl dark:bg-slate-850 dark:shadow-dark-xl rounded-2xl bg-clip-border">
    <div class="flex-auto p-6">
      <h5 class="mb-1 dark:text-white">Selamat datang, {{ auth()->user()->name }} 👋</h5>
      @unless ($isMemberView)
        <p class="mb-0 text-sm dark:text-white dark:opacity-60">
          Anda memiliki <span class="font-semibold text-blue-500">{{ $unreadNotifications }}</span> notifikasi belum dibaca.
          <a href="{{ route('notifications.index') }}" class="font-semibold text-blue-500">Lihat semua</a>
        </p>
      @endunless
    </div>
  </div>

  @if ($isMemberView)
    {{-- Dashboard anggota = menu Pintasan. Angka ringkas jadi keterangan ubin. --}}
    @php
      $w = $memberWidgets ?? [];
      $loanCaption = collect([
        ($w['overdueCount'] ?? 0) > 0 ? $w['overdueCount'].' terlambat' : null,
        ($w['borrowedCount'] ?? 0) > 0 ? $w['borrowedCount'].' dipinjam' : null,
        ($w['pendingCount'] ?? 0) > 0 ? $w['pendingCount'].' menunggu verifikasi' : null,
      ])->filter()->implode(' · ');
    @endphp
    <div class="relative flex flex-col min-w-0 mb-6 break-words bg-white border-0 shadow-xl dark:bg-slate-850 dark:shadow-dark-xl rounded-2xl bg-clip-border">
      <div class="flex-auto p-6">
        <h5 class="mb-4 dark:text-white">Pintasan</h5>

        {{-- Katalog: Jenis Hak langsung tampil sebagai ubin --}}
        <h6 class="mb-3 text-sm font-bold uppercase dark:text-white">Katalog Berkas</h6>
        <div class="grid grid-cols-2 gap-4 mb-8 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
          @foreach ($categories as $category)
            <x-shortcut-tile
              :label="$category->name"
              :caption="$category->active_books_count.' berkas'"
              icon="ni ni-tag"
              :tone="$loop->index"
              :href="route('catalog.index', ['category' => $category->id])" />
          @endforeach
          <x-shortcut-tile label="Semua Berkas" icon="ni ni-books" :tone="$categories->count()" :href="route('catalog.index', ['all' => 1])" />
        </div>

        <h6 class="mb-3 text-sm font-bold uppercase dark:text-white">Layanan</h6>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
          @can('loans.create')
            <x-shortcut-tile label="Ajukan Peminjaman" caption="Pinjam berkas" icon="ni ni-cart" :tone="1" :href="route('loans.create')" />
          @endcan
          <x-shortcut-tile label="Pengajuan Saya" :caption="$loanCaption ?: 'Riwayat peminjaman'" icon="ni ni-single-copy-04" :tone="4" :href="route('loans.index')" />
          {{-- @canany(['loan-extensions.view', 'loan-extensions.create'])
            <x-shortcut-tile
              label="Perpanjangan"
              :caption="($w['pendingExtensionCount'] ?? 0) > 0 ? $w['pendingExtensionCount'].' menunggu' : 'Perpanjang pinjaman'"
              icon="ni ni-calendar-grid-58"
              :tone="7"
              :href="route('loan-extensions.index')" />
          @endcanany --}}
          <x-shortcut-tile
            label="Notifikasi"
            :caption="$unreadNotifications > 0 ? $unreadNotifications.' belum dibaca' : 'Tidak ada yang baru'"
            icon="ni ni-bell-55"
            :tone="2"
            :href="route('notifications.index')" />
          <x-shortcut-tile label="Profil Saya" caption="Akun & keamanan" icon="ni ni-circle-08" :tone="8" :href="route('profile')" />
        </div>
      </div>
    </div>
  @endif

  @if (filled($staffCards))
    <div class="flex flex-wrap -mx-3 mb-3">
      @foreach ($staffCards as $card)
        <div class="flex w-full max-w-full px-3 mb-6 sm:w-1/2 xl:w-1/3">
          <x-stat-card :label="$card['label']" :value="$card['value']" :icon="$card['icon']" :gradient="$card['gradient']" :url="$card['url']" />
        </div>
      @endforeach
    </div>
  @endif

  @unless ($isMemberView)
  <div class="relative flex flex-col min-w-0 break-words bg-white border-0 border-solid shadow-xl dark:bg-slate-850 dark:shadow-dark-xl border-black-125 rounded-2xl bg-clip-border">
    <div class="flex justify-between p-4 pb-0 rounded-t-4">
      <h6 class="mb-0 dark:text-white">Aktivitas Terbaru</h6>
      @can('audit-logs.view')
        <a href="{{ route('audit-logs.index') }}" class="text-xs font-semibold text-blue-500">Lihat semua</a>
      @endcan
    </div>
    <div class="flex-auto p-4">
      <ul class="flex flex-col pl-0 mb-0 rounded-lg">
        @forelse ($recentActivities as $activity)
          <li class="relative flex justify-between py-2 pr-4 mb-2 border-0 rounded-xl text-inherit">
            <div class="flex items-center">
              <div class="inline-flex items-center justify-center w-8 h-8 mr-4 text-center text-white bg-center shadow-sm bg-gradient-to-tl {{ $activity->color }} rounded-xl shrink-0">
                <i class="{{ $activity->icon }} text-xxs"></i>
              </div>
              <div class="flex flex-col">
                <h6 class="mb-1 text-sm leading-normal text-slate-700 dark:text-white">{{ $activity->user?->name ?? 'Sistem' }} <span class="font-normal text-slate-500 dark:text-white/70">— {{ $activity->description }}</span></h6>
                <span class="text-xs leading-tight dark:text-white/80">{{ $activity->created_at->diffForHumans() }} · <span class="font-semibold">{{ $activity->action_label }}</span></span>
              </div>
            </div>
          </li>
        @empty
          <li class="py-4 text-sm text-center text-slate-400">Belum ada aktivitas.</li>
        @endforelse
      </ul>
    </div>
  </div>
  @endunless
@endsection
