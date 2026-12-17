{{-- Termos do Programa de Afiliados (página de termos). Valores vêm da configuração ou do próprio afiliado. --}}
@php $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',') . '%'; @endphp
<div class="af-terms-doc">
    <h3>1. Como funciona</h3>
    <p>Você recebe um cupom e um link de indicação. Quando um personal assina o Apex usando o seu cupom ou o seu link, a assinatura dele fica ligada a você.</p>

    <h3>2. Quanto você ganha</h3>
    <ul>
        <li><b>{{ $pct($commission) }} de comissão</b> sobre cada mensalidade paga pelo indicado (plano mensal ou anual), calculada sobre o valor que ele realmente pagou.</li>
        <li>A comissão vale para <b>todas as mensalidades</b>, enquanto o indicado continuar pagando o Apex.</li>
        <li>Cada indicado fica ligado a um único afiliado: o primeiro cupom ou link usado na assinatura.</li>
    </ul>

    <h3>3. Desconto para quem você indica</h3>
    <ul>
        <li>Quem assina com o seu cupom ganha <b>{{ $pct($discount) }} de desconto só na primeira cobrança</b>. As cobranças seguintes são pelo preço normal.</li>
        <li>O cupom vale só para quem está assinando o Apex pela primeira vez.</li>
        <li>Você não pode usar o seu próprio cupom.</li>
    </ul>

    <h3>4. Prazos e repasse</h3>
    <ul>
        <li>Cada comissão fica <b>"a liberar" por {{ $holdDays }} dias</b> depois do pagamento do indicado. Esse prazo protege contra estorno e chargeback.</li>
        <li>Depois desse prazo, ela passa para <b>"disponível"</b>.</li>
        <li>Por enquanto o repasse é <b>manual</b>: o Apex transfere o valor disponível (por Pix) e marca a comissão como <b>"pago"</b> no seu painel.</li>
        <li>Se o pagamento do indicado for estornado, contestado ou cancelado, a comissão daquele pagamento é cancelada. Se ela já tiver sido repassada, o valor pode ser descontado de repasses futuros.</li>
    </ul>

    <h3>5. Taxas</h3>
    <ul>
        <li><b>Entrar no programa é grátis.</b> Não há taxa de adesão nem mensalidade extra.</li>
        <li>Ser afiliado não muda a sua assinatura do Apex: ela continua com o mesmo valor e as mesmas regras.</li>
        <li>O Apex não cobra taxa sobre a sua comissão. Os impostos sobre o que você recebe são de sua responsabilidade. Se a lei exigir que o Apex retenha algum imposto no repasse, isso será feito e mostrado no seu painel.</li>
    </ul>

    <h3>6. Parceiro e afiliado</h3>
    <ul>
        <li><b>Afiliado:</b> qualquer personal que entra no programa. Ganha a comissão e continua pagando a mensalidade do Apex normalmente.</li>
        <li><b>Parceiro:</b> convidado diretamente pelo Apex. Ganha a mesma comissão e pode ficar isento da mensalidade do Apex, quando o Apex marcar a isenção. A isenção vale enquanto o parceiro estiver ativo no programa.</li>
    </ul>

    <h3>7. Regras de divulgação</h3>
    <ul>
        <li>Não é permitido: usar o próprio cupom, mandar spam, fazer propaganda enganosa, anunciar com o nome ou a marca do Apex sem autorização, nem criar contas falsas para ganhar comissão.</li>
    </ul>

    <h3>8. Pausa e encerramento</h3>
    <ul>
        <li>O Apex pode pausar ou encerrar a participação de um afiliado, por exemplo em caso de fraude ou descumprimento destes termos. Enquanto pausado, novas comissões não são geradas.</li>
        <li>Comissões já disponíveis de pagamentos válidos continuam sendo repassadas, salvo as ligadas à fraude.</li>
        <li>Você pode sair do programa quando quiser, pedindo ao suporte do Apex.</li>
    </ul>

    <h3>9. Mudanças nestes termos</h3>
    <p>O Apex pode mudar estes termos, a porcentagem ou o desconto com aviso prévio no painel. Comissões de pagamentos já feitos seguem a regra da data do pagamento.</p>
</div>
