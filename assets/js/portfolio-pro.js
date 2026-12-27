/* =============================================
   COMPONENTE: Portfólio PRO — modal de venda
   Incluir UMA vez por página (de preferência no layout, com defer).
   Funciona com qualquer número de botões .js-pro-abrir.

   Modo simulação (data-simulacao="1" no modal): não envia nada,
   mostra só a confirmação de teste.
   Modo real (data-simulacao="0"): vai para a loja com o produto,
   o artista e o plano na morada (?produto=...&artista=...&plano=...).
   ============================================= */
(function () {
    const overlay = document.getElementById('proOverlay');
    if (!overlay) return;

    const vendaView  = document.getElementById('proVendaView');
    const okView     = document.getElementById('proOkView');
    const nomeEl     = document.getElementById('proNome');
    const comprarBtn = document.getElementById('proComprar');
    let artistaId    = '';
    let ultimoFoco   = null;

    function abrir(btn) {
        ultimoFoco = btn;
        artistaId = btn.dataset.artistaId || '';
        nomeEl.textContent = btn.dataset.artistaNome || 'o teu perfil';

        overlay.classList.add('active');
        overlay.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pro-aberto');
        comprarBtn.focus();
    }

    function fechar() {
        overlay.classList.remove('active');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('pro-aberto');

        // repõe o estado inicial
        vendaView.hidden = false;
        okView.hidden = true;

        if (ultimoFoco) ultimoFoco.focus();
    }

    document.addEventListener('click', function (e) {
        const abrirBtn = e.target.closest('.js-pro-abrir');
        if (abrirBtn) {
            abrir(abrirBtn);
            return;
        }
        if (e.target.closest('#proClose, .js-pro-fechar') || e.target === overlay) {
            fechar();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('active')) fechar();
    });

    comprarBtn.addEventListener('click', function () {
        const escolhido = overlay.querySelector('input[name="plano"]:checked');
        const plano = escolhido ? escolhido.value : '';

        if (overlay.dataset.simulacao === '1') {
            // SIMULAÇÃO: nada é enviado nem gravado
            console.log('Compra simulada (Portfólio PRO):', { artistaId: artistaId, plano: plano });
            vendaView.hidden = true;
            okView.hidden = false;
            return;
        }

        // REAL: segue para a loja
        const url = new URL(overlay.dataset.checkout, window.location.origin);
        url.searchParams.set('produto', 'portfolio-pro');
        url.searchParams.set('artista', artistaId);
        url.searchParams.set('plano', plano);
        window.location.href = url.toString();
    });
})();