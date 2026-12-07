@props(['size' => 'md'])
@php
    $apexNumber = config('services.assistant.whatsapp_number');
    $apexLink = $apexNumber ? 'https://wa.me/' . $apexNumber . '?text=' . rawurlencode('oi') : null;
    // Estilos inline: funcionam mesmo sem recompilar o CSS do site (npm run build).
    $apexStyle = 'display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:12px;'
        . 'background:#25D366;color:#fff;font-weight:700;text-decoration:none;box-shadow:0 8px 20px rgba(37,211,102,.25);'
        . ($size === 'lg' ? 'padding:14px 24px;font-size:16px;' : 'padding:12px 20px;font-size:14px;');
@endphp
@if($apexLink)
    <a href="{{ $apexLink }}" target="_blank" rel="noopener" style="{{ $apexStyle }}" {{ $attributes }}>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.8 14.02c-.24.69-1.42 1.32-1.96 1.37-.5.05-1.13.07-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.17-4.94-4.36-.14-.19-1.18-1.57-1.18-3s.75-2.13 1.02-2.42c.26-.29.57-.36.76-.36h.55c.18 0 .42-.07.65.5.24.57.81 1.98.88 2.12.07.14.12.31.02.5-.09.19-.14.31-.28.48-.14.17-.3.37-.43.5-.14.14-.29.29-.12.57.17.29.74 1.22 1.59 1.98 1.09.97 2.01 1.27 2.3 1.41.29.14.45.12.62-.07.17-.19.71-.83.9-1.12.19-.29.38-.24.64-.14.26.09 1.67.79 1.96.93.29.14.48.21.55.33.07.12.07.69-.17 1.38z"/></svg>
        Chame seu assessor Apex no WhatsApp
    </a>
@endif
