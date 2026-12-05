<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    /**
     * Read an application setting saved from the Settings page.
     *
     *   setting('app_name')              -> value or default
     *   setting('per_page', 15)          -> value or 15
     */
    function setting(string $key, mixed $default = null): mixed
    {
        try {
            return Setting::get($key, $default);
        } catch (Throwable) {
            // Before migrations run (or without a database) fall back to defaults.
            return $default ?? Setting::$defaults[$key] ?? null;
        }
    }
}

if (! function_exists('max_active_loans')) {
    /**
     * Jumlah buku yang boleh dipinjam sekaligus oleh satu anggota (1–2).
     * Nilai lama di luar rentang itu otomatis dipotong.
     */
    function max_active_loans(): int
    {
        return max(1, min(Setting::MAX_ACTIVE_LOANS_LIMIT, (int) setting('max_active_loans')));
    }
}

if (! function_exists('app_name')) {
    /**
     * Display name of the application (Settings page overrides config).
     */
    function app_name(): string
    {
        return (string) (setting('app_name') ?: config('app.name'));
    }
}

if (! function_exists('uses_sidenav')) {
    /**
     * Layout dashboard memakai sidebar kecuali untuk anggota (hanya punya
     * izin `loans.view-own`): navigasi mereka lewat menu atas dan Pintasan.
     */
    function uses_sidenav(): bool
    {
        $user = auth()->user();

        return ! ($user && $user->can('loans.view-own') && ! $user->can('loans.view-all'));
    }
}
