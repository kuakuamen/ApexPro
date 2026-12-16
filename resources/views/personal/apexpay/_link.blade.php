{{-- Ligar (ou trocar a chave de) uma conta que o personal já tem no Asaas --}}
<form method="POST" action="{{ route('personal.apexpay.receiving.link') }}" class="rc-card" x-data="{ go: false }" @submit="go = true">
    @csrf
    <h2>{{ $change ? 'Trocar a chave do Asaas' : 'Ligue sua conta do Asaas' }}</h2>
    <p class="rc-mute">{{ $change ? 'Use se a chave venceu ou foi apagada no Asaas. Precisa ser da mesma conta.' : 'Faça no computador: o aplicativo do Asaas não cria a chave.' }}</p>
    <ol class="rc-steps">
        <li>Entre no <a href="https://www.asaas.com/customerApiAccessToken/index" target="_blank" rel="noopener">Asaas, em Integrações › Chaves de API</a>, e crie uma chave com o nome Apex. Para sacar pelo Apex, ela precisa ter permissão de transferências.</li>
        @unless($change)<li>No Asaas, em Integrações › Segurança, clique em <b>Habilitar Split</b>. É o que separa a taxa do Apex em cada pagamento.</li>@endunless
        <li>Copie a chave e cole aqui. Ela só aparece uma vez no Asaas.</li>
    </ol>
    <label class="l" for="rc-key">Chave de API do Asaas</label>
    <input id="rc-key" name="api_key" type="password" autocomplete="off" spellcheck="false" maxlength="600" placeholder="{{ $isTest ? '$aact_hmlg_...' : '$aact_prod_...' }}" required>
    @error('api_key')<div class="rc-err" role="alert">{{ $message }}</div>@enderror
    <label class="rc-ok">
        <input type="checkbox" name="consent" value="1" required>
        <span>Autorizo o Apex a usar esta chave para cobrar meus alunos, consultar saldo e pedir antecipação quando eu mandar, e aceito as taxas acima.</span>
    </label>
    <p class="rc-mute" style="margin-top:10px;">A chave fica guardada com criptografia. Se você apagar a chave no Asaas, o Apex perde o acesso, mas as recorrências já criadas continuam cobrando até serem canceladas.</p>
    <button type="submit" class="rc-btn" :disabled="go" x-text="go ? 'Conferindo a conta...' : '{{ $change ? 'Trocar chave' : 'Ligar minha conta' }}'">{{ $change ? 'Trocar chave' : 'Ligar minha conta' }}</button>
</form>
