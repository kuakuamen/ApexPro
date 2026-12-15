<?php

namespace App\Support;

/** Ícones do app do aluno (traço, 24×24), no lugar dos emojis. */
class StIcon
{
    private const PATHS = [
        'wallet' => 'M4 7a2 2 0 012-2h11v4M4 7v10a2 2 0 002 2h13a1 1 0 001-1V10a1 1 0 00-1-1H6a2 2 0 01-2-2zM16 14h.01',
        'home' => 'M3 10.5L12 3l9 7.5M5 9v11h5v-6h4v6h5V9',
        'barbell' => 'M2 12h2M20 12h2M6 7v10M18 7v10M4 9v6M20 9v6M6 12h12',
        'salad' => 'M4 11h16a8 8 0 01-16 0zM12 11V6M9 7l3-1 3 1M7 11c0-2 1-3 2-4M17 11c0-2-1-3-2-4',
        'chart' => 'M3 3v18h18M7 15l4-4 3 3 6-7',
        'user' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 21a8 8 0 0116 0',
        'bell' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
        'play' => 'M7 5v14l12-7z',
        'check' => 'M5 13l4 4L19 7',
        'check-circle' => 'M9 12l2 2 4-4M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'circle' => 'M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'chevron-right' => 'M9 5l7 7-7 7',
        'chevron-down' => 'M19 9l-7 7-7-7',
        'arrow-left' => 'M15 19l-7-7 7-7',
        'whatsapp' => 'M3 21l1.7-5A9 9 0 1112 21a9 9 0 01-4.4-1.1L3 21zM9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.5-2-1-1 1c-1.2-.5-2.5-1.8-3-3l1-1-1-2L9 8.5z',
        'file' => 'M7 21h10a2 2 0 002-2V9.4a1 1 0 00-.3-.7l-5.4-5.4a1 1 0 00-.7-.3H7a2 2 0 00-2 2v14a2 2 0 002 2zM9 13h6M9 17h6',
        'download' => 'M12 4v12m0 0l-4-4m4 4l4-4M5 20h14',
        'camera' => 'M3 8a2 2 0 012-2h2l2-2h6l2 2h2a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V8zM12 17a4 4 0 100-8 4 4 0 000 8z',
        'flame' => 'M12 21c-4 0-7-3-7-6.5 0-3 2-5 3.5-6.5.5 2 1.5 3 2.5 3.5C11 8 12 5 14 3c1 3 5 5.5 5 10.5C19 18 16 21 12 21z',
        'clock' => 'M12 7v5l3 3M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'message' => 'M8 10h8M8 14h5M21 12a9 9 0 01-13.3 7.9L3 21l1.1-4.7A9 9 0 1121 12z',
        'photo' => 'M4 16l4.6-4.6a2 2 0 012.8 0L16 16m-2-2l1.6-1.6a2 2 0 012.8 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
        'calendar' => 'M8 3v4M16 3v4M4 10h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z',
        'trophy' => 'M8 21h8M12 17v4M7 4h10v5a5 5 0 01-10 0V4zM7 6H4v1a3 3 0 003 3M17 6h3v1a3 3 0 01-3 3',
        'logout' => 'M17 16l4-4-4-4M21 12H9M13 20H6a2 2 0 01-2-2V6a2 2 0 012-2h7',
        'skip' => 'M5 5l10 7-10 7V5zM19 5v14',
        'ruler' => 'M4 17L17 4l3 3L7 20zM8 13l2 2M11 10l2 2M14 7l2 2',
        'scale' => 'M12 3v18M5 21h14M6 7h12M6 7l-3 7a3 3 0 006 0L6 7zM18 7l-3 7a3 3 0 006 0l-3-7z',
        'mail' => 'M3 7l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z',
        'phone' => 'M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z',
    ];

    public static function svg(string $name, string $class = 'st-i', float $stroke = 2): string
    {
        $d = self::PATHS[$name] ?? self::PATHS['circle'];
        $fill = $name === 'play' ? 'currentColor' : 'none';

        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="' . $fill . '" stroke="currentColor" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
    }
}
