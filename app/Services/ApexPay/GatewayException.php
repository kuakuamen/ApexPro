<?php

namespace App\Services\ApexPay;

use Illuminate\Http\Request;

/** O gateway recusou ou não respondeu. A mensagem pode ser mostrada na tela. */
class GatewayException extends \RuntimeException
{
    public function render(Request $request)
    {
        return $request->expectsJson()
            ? response()->json(['message' => $this->getMessage()], 502)
            : back()->withInput()->with('error', $this->getMessage());
    }
}
