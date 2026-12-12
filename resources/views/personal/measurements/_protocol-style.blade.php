{{-- Visual da janela "Escolha o protocolo" no estilo do ApexPro (cartão escolhido = .border-teal-500, que o script já coloca). --}}
<style>
    #protocolModal .fixed.inset-0[aria-hidden] { background: rgba(11, 11, 18, .6) !important; backdrop-filter: blur(3px); }
    #protocolModal .inline-block.align-bottom { background: #fff !important; border: 1px solid #ececf3 !important; border-radius: 24px !important; box-shadow: 0 30px 80px rgba(11, 11, 18, .3) !important; }
    #protocolModal .h-12.w-12 { width: 56px !important; height: 56px !important; border: 0 !important; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7) !important; box-shadow: 0 10px 24px rgba(99, 102, 241, .35); }
    #protocolModal .h-12.w-12 svg { color: #fff !important; }
    #protocolModal #modal-title { color: #0b0b12 !important; font-size: 21px !important; font-weight: 900 !important; letter-spacing: -.01em; }
    #protocolModal #modal-title + p { color: #6b6b80 !important; }
    #protocolModal .protocol-card { position: relative; background: #fff !important; border: 2px solid #ececf3 !important; border-radius: 18px !important; padding: 18px !important; box-shadow: 0 6px 18px rgba(17, 17, 34, .04); }
    #protocolModal .protocol-card:hover { border-color: #c4b5fd !important; transform: translateY(-2px); }
    #protocolModal .protocol-card.border-teal-500 { border-color: #7c3aed !important; background: #f7f3ff !important; box-shadow: 0 0 0 4px rgba(124, 58, 237, .12), 0 12px 28px rgba(99, 102, 241, .16); }
    #protocolModal .protocol-card.border-teal-500::after { content: '✓'; position: absolute; top: 12px; right: 12px; width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 900; color: #fff; background: linear-gradient(135deg, #6366f1, #a855f7); }
    #protocolModal .protocol-card h4 { color: #6d28d9 !important; font-size: 14px !important; font-weight: 900 !important; letter-spacing: .01em; padding-right: 28px; }
    #protocolModal .protocol-card .text-stone-400 { color: #77728a !important; }
    #protocolModal .protocol-card .text-stone-100 { color: #0b0b12 !important; font-family: inherit !important; font-weight: 800 !important; }
    #protocolModal .protocol-card .text-teal-200 { font-family: inherit !important; font-size: 22px !important; font-weight: 900 !important; background: linear-gradient(135deg, #6366f1, #a855f7); -webkit-background-clip: text; background-clip: text; color: transparent !important; }
    #protocolModal button[onclick="closeProtocolModal()"] { background: #fff !important; color: #33334a !important; border: 1px solid #dcdce8 !important; border-radius: 999px !important; height: 46px; align-items: center; font-weight: 700 !important; opacity: 1 !important; }
    #protocolModal button[onclick="closeProtocolModal()"]:hover { border-color: #8b5cf6 !important; color: #6d28d9 !important; }
    #protocolModal #confirmButton { background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7) !important; color: #fff !important; border: 0 !important; border-radius: 999px !important; height: 46px; align-items: center; font-weight: 800 !important; box-shadow: 0 10px 24px rgba(99, 102, 241, .3); }
    #protocolModal #confirmButton:disabled { opacity: .45 !important; box-shadow: none; }
    #protocolModal #errorMessage { background: #fff1f2 !important; border-color: #fecdd3 !important; color: #be123c !important; }
</style>
