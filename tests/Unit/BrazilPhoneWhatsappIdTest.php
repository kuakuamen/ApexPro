<?php

namespace Tests\Unit;

use App\Support\BrazilPhone;
use PHPUnit\Framework\TestCase;

/** O robô precisa mandar para o número como a conta existe no WhatsApp. */
class BrazilPhoneWhatsappIdTest extends TestCase
{
    public function test_ddd_31_para_cima_tira_o_nono_digito(): void
    {
        $this->assertSame('554598341520', BrazilPhone::whatsappId('(45) 99834-1520'));
        $this->assertSame('554598341520', BrazilPhone::whatsappId('5545998341520'));
        $this->assertSame('554598341520', BrazilPhone::whatsappId('554598341520'));
        $this->assertSame('553199998888', BrazilPhone::whatsappId('(31) 9 9999-8888'));
    }

    public function test_ddd_11_a_28_mantem_o_nono_digito(): void
    {
        $this->assertSame('5511999998888', BrazilPhone::whatsappId('(11) 99999-8888'));
        $this->assertSame('5521988887777', BrazilPhone::whatsappId('21988887777'));
    }

    public function test_fixo_e_invalido(): void
    {
        $this->assertSame('554532223344', BrazilPhone::whatsappId('(45) 3222-3344'));
        $this->assertNull(BrazilPhone::whatsappId('123'));
    }
}
