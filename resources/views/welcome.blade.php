<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10212a">
    <meta name="description" content="Demonstração de gestão contratual com trilha de auditoria e controle de saldo.">
    <title>Marco | Gestão de contratos</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f5f5f1] text-[#18272c] antialiased">
    <header class="mx-auto flex max-w-7xl items-center justify-between px-6 py-6 lg:px-10">
        <a class="flex items-center gap-3" href="/" aria-label="Marco, início">
            <span class="grid size-10 place-items-center rounded-xl bg-[#10212a] text-sm font-bold text-white">M</span>
            <span class="text-sm font-semibold tracking-wide">MARCO <span class="font-normal text-[#5c6b6d]">/ contratos</span></span>
        </a>
        <a href="{{ url('/admin/login') }}" class="rounded-full border border-[#c9d0cb] px-5 py-2.5 text-sm font-semibold transition hover:border-[#10212a] hover:bg-white">Acessar demonstração <span aria-hidden="true">↗</span></a>
    </header>

    <main>
        <section class="mx-auto grid max-w-7xl gap-12 px-6 pb-20 pt-10 lg:grid-cols-[1.1fr_.9fr] lg:items-center lg:px-10 lg:pb-28 lg:pt-16">
            <div>
                <p class="mb-6 flex items-center gap-3 text-xs font-semibold uppercase tracking-[.2em] text-[#527268]"><span class="h-px w-8 bg-[#527268]"></span> Controle contratual, com contexto</p>
                <h1 class="max-w-3xl text-5xl font-semibold leading-[1.05] tracking-[-.05em] sm:text-6xl lg:text-7xl">Decisões claras para cada etapa do contrato.</h1>
                <p class="mt-7 max-w-xl text-lg leading-8 text-[#526165]">Uma demonstração independente para acompanhar vigência, medições, saldo disponível e histórico de decisões em um só lugar.</p>
                <div class="mt-9 flex flex-wrap items-center gap-4">
                    <a href="{{ url('/admin/login') }}" class="rounded-full bg-[#10212a] px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-[#29424a]">Entrar no painel <span aria-hidden="true">→</span></a>
                    <span class="text-sm text-[#647174]">Dados de demonstração, sem integração externa</span>
                </div>
                <div class="mt-12 flex items-center gap-8 border-t border-[#d8ddd8] pt-6 text-sm text-[#5c6b6d]">
                    <p><strong class="block text-xl font-semibold text-[#18272c]">4</strong> perfis de acesso</p>
                    <p><strong class="block text-xl font-semibold text-[#18272c]">1</strong> saldo transacional</p>
                    <p><strong class="block text-xl font-semibold text-[#18272c]">100%</strong> dados fictícios</p>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-xl">
                <div class="absolute -inset-4 rounded-[2rem] bg-[#dbe5df]"></div>
                <div class="relative overflow-hidden rounded-[1.5rem] border border-[#d4ded8] bg-white shadow-[0_24px_70px_-40px_rgba(16,33,42,.45)]">
                    <div class="flex items-center justify-between border-b border-[#e8ece8] px-6 py-5">
                        <div><p class="text-xs text-[#70807e]">VISÃO GERAL</p><h2 class="mt-1 font-semibold">Contrato CT-042</h2></div>
                        <span class="rounded-full bg-[#edf4ef] px-3 py-1.5 text-xs font-medium text-[#426c54]">Em vigência</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 p-5 sm:p-6">
                        <div class="rounded-xl bg-[#f6f7f3] p-4"><p class="text-xs text-[#74817f]">Valor contratado</p><p class="mt-2 text-xl font-semibold">R$ 10.000,00</p></div>
                        <div class="rounded-xl bg-[#f6f7f3] p-4"><p class="text-xs text-[#74817f]">Saldo disponível</p><p class="mt-2 text-xl font-semibold">R$ 6.750,00</p></div>
                    </div>
                    <div class="px-5 pb-5 sm:px-6 sm:pb-6">
                        <div class="mb-3 flex items-center justify-between text-xs text-[#74817f]"><span>EXECUÇÃO FINANCEIRA</span><span>32,5%</span></div>
                        <div class="h-2 overflow-hidden rounded-full bg-[#e9eeea]"><div class="h-full w-[32.5%] rounded-full bg-[#608b6c]"></div></div>
                        <div class="mt-7 space-y-3">
                            <div class="flex items-center gap-3 rounded-xl border border-[#e8ece8] p-3.5"><span class="grid size-9 place-items-center rounded-full bg-[#f4efe2] text-sm text-[#a3752c]">◷</span><div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">Medição 03 · Atendimento corretivo</p><p class="mt-0.5 text-xs text-[#74817f]">Aguardando análise</p></div><span class="text-sm font-medium">R$ 4.000</span></div>
                            <div class="flex items-center gap-3 rounded-xl border border-[#e8ece8] p-3.5"><span class="grid size-9 place-items-center rounded-full bg-[#edf4ef] text-sm text-[#426c54]">✓</span><div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">Medição 01 · Manutenção mensal</p><p class="mt-0.5 text-xs text-[#74817f]">Aprovada · trilha registrada</p></div><span class="text-sm font-medium">R$ 3.250</span></div>
                        </div>
                    </div>
                </div>
                <p class="relative mt-4 text-center text-xs text-[#73817f]">Visual de referência. Os valores reais vêm do banco de demonstração.</p>
            </div>
        </section>

        <section class="border-y border-[#e0e4df] bg-white">
            <div class="mx-auto grid max-w-7xl gap-8 px-6 py-12 sm:grid-cols-2 lg:grid-cols-4 lg:px-10">
                <div><p class="text-xs font-semibold uppercase tracking-[.16em] text-[#65816f]">01 / Vigência</p><h2 class="mt-3 font-semibold">Acompanhe prazos</h2><p class="mt-2 text-sm leading-6 text-[#677477]">Datas de início e encerramento com indicadores para contratos próximos do vencimento.</p></div>
                <div><p class="text-xs font-semibold uppercase tracking-[.16em] text-[#65816f]">02 / Medição</p><h2 class="mt-3 font-semibold">Registre a execução</h2><p class="mt-2 text-sm leading-6 text-[#677477]">Cada medição segue de rascunho para análise e recebe uma decisão identificada.</p></div>
                <div><p class="text-xs font-semibold uppercase tracking-[.16em] text-[#65816f]">03 / Saldo</p><h2 class="mt-3 font-semibold">Proteja o limite</h2><p class="mt-2 text-sm leading-6 text-[#677477]">A aprovação bloqueia o contrato e recalcula as medições aprovadas na transação.</p></div>
                <div><p class="text-xs font-semibold uppercase tracking-[.16em] text-[#65816f]">04 / Evidências</p><h2 class="mt-3 font-semibold">Guarde documentos</h2><p class="mt-2 text-sm leading-6 text-[#677477]">Arquivos de contrato ficam privados e o download exige acesso à área correspondente.</p></div>
            </div>
        </section>
    </main>
    <footer class="mx-auto flex max-w-7xl flex-col gap-3 px-6 py-7 text-xs text-[#74817f] sm:flex-row sm:items-center sm:justify-between lg:px-10">
        <p>MARCO · demonstração de gestão contratual</p>
        <p>Dados sintéticos · uso local para avaliação técnica</p>
    </footer>
</body>
</html>
