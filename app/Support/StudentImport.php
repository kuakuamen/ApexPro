<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Importação de cadastros de alunos (planilha Excel/CSV ou lista lida pela IA).
 * Acha as colunas pelo nome do cabeçalho, limpa os dados e marca o que precisa de atenção.
 */
class StudentImport
{
    public const MAX_ROWS = 1000;

    /** Palavras do cabeçalho que indicam cada campo (sem acento, minúsculas). */
    private const HEADERS = [
        'name' => ['nome', 'aluno', 'cliente', 'name', 'nome completo'],
        'email' => ['email', 'e-mail', 'e mail', 'correio'],
        'phone' => ['telefone', 'celular', 'whatsapp', 'whats', 'fone', 'phone', 'contato', 'tel'],
        'birth_date' => ['nascimento', 'data de nascimento', 'aniversario', 'birth', 'dt nasc', 'data nasc'],
        'gender' => ['sexo', 'genero', 'gender'],
    ];

    /** Lê a primeira aba da planilha e devolve linhas no formato padrão. */
    public static function fromSpreadsheet(string $path, ?string $extension = null): array
    {
        $ext = strtolower((string) $extension);
        if (in_array($ext, ['csv', 'txt'], true)) {
            $rows = self::readCsv($path);
        } else {
            $sheets = Excel::toArray(new class {}, $path, null, $ext === 'xls' ? \Maatwebsite\Excel\Excel::XLS : \Maatwebsite\Excel\Excel::XLSX);
            $rows = $sheets[0] ?? [];
        }

        // Cabeçalho = a linha (entre as 10 primeiras) com coluna de nome que reconhece mais colunas.
        // Assim um título como "Relatório de alunos" acima da tabela não é confundido com o cabeçalho.
        $map = null;
        $start = 0;
        foreach (array_slice($rows, 0, 10, true) as $i => $row) {
            $candidate = self::mapHeader(is_array($row) ? $row : []);
            if (isset($candidate['name']) && ($map === null || count($candidate) > count($map))) {
                $map = $candidate;
                $start = $i + 1;
            }
        }
        if ($map === null) {
            // Sem cabeçalho reconhecível: primeira coluna é o nome.
            $map = ['name' => 0];
        }

        $out = [];
        foreach (array_slice($rows, $start) as $row) {
            $item = [];
            foreach ($map as $field => $col) {
                $item[$field] = $row[$col] ?? null;
            }
            $out[] = $item;
        }

        return self::normalizeAll($out);
    }


    /** CSV do Excel brasileiro: separador ; ou , ou tab, e às vezes sem UTF-8. */
    private static function readCsv(string $path): array
    {
        $text = (string) file_get_contents($path);
        $text = preg_replace('/^﻿/', '', $text);
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $first = strtok($text, "
") ?: '';
        $counts = [';' => substr_count($first, ';'), ',' => substr_count($first, ','), "	" => substr_count($first, "	")];
        arsort($counts);
        $sep = array_key_first($counts);

        $h = fopen('php://temp', 'r+');
        fwrite($h, $text);
        rewind($h);
        $rows = [];
        while (($row = fgetcsv($h, 0, $sep, '"', '')) !== false) {
            $rows[] = $row;
            if (count($rows) > self::MAX_ROWS + 10) {
                break;
            }
        }
        fclose($h);

        return $rows;
    }

    /** Linhas vindas da IA: {"students":[...]} */
    public static function fromAi(array $data): array
    {
        return self::normalizeAll(is_array($data['students'] ?? null) ? $data['students'] : []);
    }

    private static function mapHeader(array $row): array
    {
        $map = [];
        foreach ($row as $col => $cell) {
            $text = self::plain((string) $cell);
            if ($text === '') {
                continue;
            }
            foreach (self::HEADERS as $field => $words) {
                if (isset($map[$field])) {
                    continue;
                }
                foreach ($words as $w) {
                    if ($text === $w || str_contains($text, $w)) {
                        $map[$field] = $col;
                        continue 3;
                    }
                }
            }
        }

        return $map;
    }

    private static function plain(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtolower(\Illuminate\Support\Str::ascii($s))));
    }

    private static function normalizeAll(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $row = self::normalize(is_array($r) ? $r : []);
            if ($row['name'] === '' && $row['email'] === '' && $row['phone'] === '') {
                continue; // linha vazia
            }
            $out[] = $row;
            if (count($out) >= self::MAX_ROWS) {
                break;
            }
        }

        return $out;
    }

    public static function normalize(array $r): array
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) ($r['name'] ?? '')));
        // Nome todo em maiúsculas/minúsculas vira "Nome Sobrenome"
        if ($name !== '' && ($name === mb_strtoupper($name) || $name === mb_strtolower($name))) {
            $name = mb_convert_case(mb_strtolower($name), MB_CASE_TITLE);
        }

        $email = mb_strtolower(trim((string) ($r['email'] ?? '')));
        $phone = BrazilPhone::national((string) ($r['phone'] ?? ''));

        return [
            'name' => mb_substr($name, 0, 255),
            'email' => $email === 'null' ? '' : $email,
            'phone' => mb_substr($phone, 0, 20),
            'birth_date' => self::date($r['birth_date'] ?? null),
            'gender' => self::gender($r['gender'] ?? null),
        ];
    }

    private static function date(mixed $v): string
    {
        if ($v === null || $v === '' || $v === 'null') {
            return '';
        }
        try {
            if (is_numeric($v) && (float) $v > 1000 && (float) $v < 80000) {
                // Número de série do Excel (dias desde 1899-12-30)
                return Carbon::create(1899, 12, 30)->addDays((int) $v)->toDateString();
            }
            $s = trim((string) $v);
            if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{2,4})$#', $s, $m)) {
                $year = strlen($m[3]) === 2 ? ((int) $m[3] > (int) date('y') ? 1900 : 2000) + (int) $m[3] : (int) $m[3];

                return checkdate((int) $m[2], (int) $m[1], $year) ? sprintf('%04d-%02d-%02d', $year, $m[2], $m[1]) : '';
            }
            $d = Carbon::parse($s);

            return $d->year > 1900 && $d->isPast() ? $d->toDateString() : '';
        } catch (\Throwable) {
            return '';
        }
    }

    private static function gender(mixed $v): string
    {
        $g = self::plain((string) $v);

        return match (true) {
            in_array($g, ['m', 'masc', 'masculino', 'homem', 'male'], true) => 'M',
            in_array($g, ['f', 'fem', 'feminino', 'mulher', 'female'], true) => 'F',
            default => '',
        };
    }

    /**
     * Marca cada linha: 'ok', 'missing_email', 'invalid_email', 'email_taken', 'mine', 'duplicate'.
     * $personalId identifica quem já é aluno do personal (não duplica).
     */
    public static function annotate(array $rows, int $personalId): array
    {
        $emails = array_values(array_filter(array_column($rows, 'email')));
        $existing = $emails ? User::whereIn('email', $emails)->get(['id', 'email'])->keyBy(fn ($u) => mb_strtolower($u->email)) : collect();
        $mine = $existing->isNotEmpty()
            ? \App\Models\ProfessionalStudent::where('professional_id', $personalId)->whereIn('student_id', $existing->pluck('id'))->pluck('student_id')->flip()
            : collect();

        $seen = [];
        foreach ($rows as $i => $row) {
            $email = $row['email'];
            $status = 'ok';
            if ($email === '') {
                $status = 'missing_email';
            } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $status = 'invalid_email';
            } elseif (isset($seen[$email])) {
                $status = 'duplicate';
            } elseif ($existing->has($email)) {
                $status = $mine->has($existing[$email]->id) ? 'mine' : 'email_taken';
            }
            if ($email !== '') {
                $seen[$email] = true;
            }
            if ($row['name'] === '') {
                $status = 'missing_name';
            }
            $rows[$i]['status'] = $status;
        }

        return $rows;
    }

    public const STATUS_LABELS = [
        'ok' => ['Pronto', 'ok'],
        'missing_email' => ['Falta o e-mail', 'warn'],
        'invalid_email' => ['E-mail com erro', 'warn'],
        'missing_name' => ['Falta o nome', 'warn'],
        'duplicate' => ['Repetido na lista', 'skip'],
        'mine' => ['Já é seu aluno', 'skip'],
        'email_taken' => ['E-mail já usado no Apex', 'skip'],
    ];
}
