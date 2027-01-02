<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Anamnese Nutricional</title>
    <style>
        @page { margin: 22px 26px; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #111827;
            font-size: 12px;
            line-height: 1.45;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .title {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
            color: #0f172a;
        }
        .subtitle {
            margin: 4px 0 0;
            font-size: 11px;
            color: #4b5563;
        }
        .meta {
            margin: 10px 0 0;
            font-size: 11px;
            color: #1f2937;
        }
        .meta span {
            display: inline-block;
            margin-right: 14px;
        }
        .section {
            margin-top: 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            overflow: hidden;
        }
        .section h2 {
            margin: 0;
            padding: 8px 10px;
            background: #f3f4f6;
            font-size: 13px;
            font-weight: 700;
            color: #111827;
        }
        .section-content {
            padding: 10px 12px;
        }
        .q {
            margin-bottom: 9px;
        }
        .q:last-child {
            margin-bottom: 0;
        }
        .q strong {
            display: block;
            margin-bottom: 3px;
            font-size: 11px;
            color: #111827;
        }
        .options {
            font-size: 11px;
            color: #374151;
        }
        .line {
            border-bottom: 1px solid #9ca3af;
            height: 16px;
            margin-top: 5px;
        }
        .line-lg {
            border-bottom: 1px solid #9ca3af;
            height: 30px;
            margin-top: 5px;
        }
        .footer {
            margin-top: 16px;
            font-size: 10px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 class="title">Anamnese Nutricional - ApexPro</h1>
        <p class="subtitle">Questionário para o aluno preencher e devolver ao profissional.</p>
        <div class="meta">
            <span><strong>Aluno:</strong> {{ $student->name }}</span>
            <span><strong>Telefone:</strong> {{ $student->phone ?: '-' }}</span>
            <span><strong>Email:</strong> {{ $student->email ?: '-' }}</span>
        </div>
        <div class="meta">
            <span><strong>Profissional:</strong> {{ $professional->name }}</span>
            <span><strong>Gerado em:</strong> {{ $generatedAt->format('d/m/Y H:i') }}</span>
        </div>
    </div>

    <div class="section">
        <h2>Objetivo e corpo</h2>
        <div class="section-content">
            <div class="q"><strong>1. Qual é o seu objetivo?</strong><div class="options">[ ] Perder gordura   [ ] Ganhar massa   [ ] Saúde geral   [ ] Definição   [ ] Performance esportiva</div></div>
            <div class="q"><strong>2. Idade</strong><div class="line"></div></div>
            <div class="q"><strong>3. Sexo</strong><div class="options">[ ] Feminino   [ ] Masculino</div></div>
            <div class="q"><strong>4. Peso atual (kg)</strong><div class="line"></div></div>
            <div class="q"><strong>5. Altura (cm)</strong><div class="line"></div></div>
            <div class="q"><strong>6. Peso desejado (kg)</strong><div class="line"></div></div>
            <div class="q"><strong>7. Possui medidas? (opcional. Ex: cintura, quadril, braço)</strong><div class="line-lg"></div></div>
        </div>
    </div>

    <div class="section">
        <h2>Treino</h2>
        <div class="section-content">
            <div class="q"><strong>8. Você treina hoje?</strong><div class="options">[ ] Sim, treino atualmente   [ ] Já treinei, mas estou parado(a)   [ ] Nunca treinei</div></div>
            <div class="q"><strong>9. Nível de treino</strong><div class="options">[ ] Iniciante (menos de 6 meses)   [ ] Intermediário (6 meses a 2 anos)   [ ] Avançado (mais de 2 anos)</div></div>
            <div class="q"><strong>10. Quantos dias por semana treina?</strong><div class="line"></div></div>
            <div class="q"><strong>11. Duração de cada treino</strong><div class="options">[ ] Até 30 min   [ ] De 30 a 60 min   [ ] Mais de 60 min</div></div>
            <div class="q"><strong>12. O que você pratica ou praticava?</strong><div class="options">[ ] Musculação   [ ] Corrida   [ ] Caminhada   [ ] Crossfit   [ ] Luta   [ ] Bike   [ ] Natação   [ ] Dança   [ ] Outra</div></div>
            <div class="q"><strong>13. Onde treina ou vai treinar?</strong><div class="options">[ ] Academia   [ ] Em casa   [ ] Ao ar livre   [ ] Estúdio ou box</div></div>
            <div class="q"><strong>14. Em qual período do dia treina ou pode treinar?</strong><div class="options">[ ] Manhã   [ ] Tarde   [ ] Noite   [ ] Varia</div></div>
            <div class="q"><strong>15. Come algo antes do treino?</strong><div class="options">[ ] Sim, sempre   [ ] Às vezes   [ ] Não, treino em jejum</div></div>
            <div class="q"><strong>16. Come algo logo após o treino?</strong><div class="options">[ ] Sim, sempre   [ ] Às vezes   [ ] Não costumo</div></div>
        </div>
    </div>

    <div class="section">
        <h2>Rotina</h2>
        <div class="section-content">
            <div class="q"><strong>17. Como é seu dia fora do treino?</strong><div class="options">[ ] Sentado(a) a maior parte do dia   [ ] Em pé ou andando bastante   [ ] Trabalho pesado, com esforço físico</div></div>
            <div class="q"><strong>18. A que horas acorda?</strong><div class="line"></div></div>
            <div class="q"><strong>19. A que horas dorme?</strong><div class="line"></div></div>
        </div>
    </div>

    <div class="section">
        <h2>Saúde</h2>
        <div class="section-content">
            <div class="q"><strong>20. Tem alguma doença diagnosticada?</strong><div class="options">[ ] Diabetes   [ ] Hipertensão   [ ] Colesterol alto   [ ] Tireoide   [ ] Nenhuma   [ ] Outra</div></div>
            <div class="q"><strong>21. Usa algum medicamento contínuo? Se sim, qual?</strong><div class="line-lg"></div></div>
            <div class="q"><strong>22. Tem alguma lesão ou dor? Se sim, onde?</strong><div class="line-lg"></div></div>
            <div class="q"><strong>23. Usa algum suplemento? Se sim, qual?</strong><div class="line-lg"></div></div>
            <div class="q"><strong>24. Está grávida ou amamentando?</strong><div class="options">[ ] Não   [ ] Grávida   [ ] Amamentando</div></div>
            <div class="q"><strong>25. Tem alguma restrição ou intolerância alimentar?</strong><div class="options">[ ] Lactose   [ ] Glúten   [ ] Frutose   [ ] Nenhuma   [ ] Outra</div></div>
            <div class="q"><strong>26. Tem alguma alergia alimentar?</strong><div class="options">[ ] Amendoim   [ ] Frutos do mar   [ ] Ovos   [ ] Nozes   [ ] Soja   [ ] Nenhuma   [ ] Outra</div></div>
        </div>
    </div>

    <div class="section">
        <h2>Alimentação atual</h2>
        <div class="section-content">
            <div class="q"><strong>27. O que você come em um dia normal?</strong><div class="line-lg"></div><div class="line-lg"></div></div>
            <div class="q"><strong>28. Quantas refeições faz por dia?</strong><div class="line"></div></div>
            <div class="q"><strong>29. Quantos litros de água bebe por dia?</strong><div class="line"></div></div>
            <div class="q"><strong>30. Come fora de casa com frequência?</strong><div class="options">[ ] Todos os dias   [ ] 3-4x por semana   [ ] 1-2x por semana   [ ] Raramente</div></div>
            <div class="q"><strong>31. Consome bebida alcoólica?</strong><div class="options">[ ] Não   [ ] Socialmente   [ ] 1-2x por semana   [ ] Frequentemente</div></div>
        </div>
    </div>

    <div class="section">
        <h2>Preferências</h2>
        <div class="section-content">
            <div class="q"><strong>32. Quais alimentos você detesta ou não consegue comer?</strong><div class="line-lg"></div></div>
            <div class="q"><strong>33. Quais são seus alimentos favoritos?</strong><div class="line-lg"></div></div>
            <div class="q"><strong>34. Segue algum estilo alimentar?</strong><div class="options">[ ] Sem restrição   [ ] Vegetariano   [ ] Vegano   [ ] Low carb   [ ] Cetogênico   [ ] Outro</div></div>
        </div>
    </div>

    <div class="section">
        <h2>Comportamento</h2>
        <div class="section-content">
            <div class="q"><strong>35. Tem hábito de comer quando está ansioso(a) ou estressado(a)?</strong><div class="options">[ ] Nunca   [ ] Raramente   [ ] Às vezes   [ ] Frequentemente</div></div>
            <div class="q"><strong>36. Já tentou fazer dieta antes? Conseguiu manter?</strong><div class="options">[ ] Nunca tentei   [ ] Tentei e mantive   [ ] Tentei, mas não consegui manter</div></div>
            <div class="q"><strong>37. Horário com mais fome</strong><div class="line"></div></div>
            <div class="q"><strong>38. Horário com menos fome</strong><div class="line"></div></div>
            <div class="q"><strong>39. Quer contar mais alguma coisa?</strong><div class="line-lg"></div></div>
        </div>
    </div>

    <div class="footer">
        Assinatura do aluno: ______________________________________
    </div>
</body>
</html>
