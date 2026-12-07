<?php

namespace App\Support;

use App\Models\ProfessionalStudent;
use App\Models\User;

/** O personal do aluno (marca e contato) para o app do aluno. */
class StudentContext
{
    public static function professional(User $student): ?User
    {
        return ProfessionalStudent::where('student_id', $student->id)
            ->where('type', 'personal')
            ->with('professional')
            ->first()?->professional
            ?? ProfessionalStudent::where('student_id', $student->id)->with('professional')->first()?->professional;
    }

    /** Link do WhatsApp do personal (com o DDI 55 quando faltar). */
    public static function whatsappUrl(?User $professional, string $text = ''): ?string
    {
        $digits = preg_replace('/\D/', '', (string) ($professional?->phone ?? ''));
        if (strlen($digits) === 10 || strlen($digits) === 11) {
            $digits = '55' . $digits;
        }
        if (strlen($digits) < 12) {
            return null;
        }

        return 'https://wa.me/' . $digits . ($text !== '' ? '?text=' . rawurlencode($text) : '');
    }

    public static function firstName(?User $u): string
    {
        return trim(explode(' ', trim((string) $u?->name))[0] ?? '') ?: 'seu personal';
    }
}
