<?php

namespace App\Support;

/** Endereço do aluno numa linha só. O endereço é opcional: sem rua, cidade nem CEP, fica vazio. */
class StudentAddress
{
    public static function line(array $a): ?string
    {
        $street = trim(implode(", ", array_filter([$a["address_street"] ?? null, $a["address_number"] ?? null])));
        $city = trim(implode("/", array_filter([$a["address_city"] ?? null, $a["address_state"] ?? null])));
        $parts = array_filter([$street, $a["address_neighborhood"] ?? null, $city]);
        $line = implode(" - ", $parts);
        if (! empty($a["address_cep"])) {
            $line .= ($line !== "" ? " - " : "") . "CEP " . $a["address_cep"];
        }

        return $line !== "" ? $line : null;
    }
}
