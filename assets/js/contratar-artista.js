/* =============================================
   COMPONENTE: Contratar artista — comportamento
   ============================================= */
(function () {
    const overlay = document.getElementById('contratarOverlay');
    if (!overlay) return;

    const form      = document.getElementById('contratarForm');
    const formView  = document.getElementById('contratarFormView');
    const nomeEl    = document.getElementById('contratarNome');
    const idInput   = document.getElementById('contratarArtistaId');
    const dataInput = document.getElementById('cData');
    const submitBtn = document.getElementById('contratarSubmit');
    const erroEl    = document.getElementById('contratarErro');
	
	const okView    = document.getElementById('contratarOkView');
	const indisponivelView = document.getElementById('contratarIndisponivelView');

    let ultimoFoco  = null;

    function abrir(btn) {
		ultimoFoco = btn;
		idInput.value = btn.dataset.artistaId || '';
		nomeEl.textContent = btn.dataset.artistaNome || 'este artista';

		// não permite datas no passado (data local, não UTC)
		const h = new Date();
		dataInput.min = [h.getFullYear(), h.getMonth() + 1, h.getDate()]
			.map(n => String(n).padStart(2, '0')).join('-');

		const activo = btn.dataset.contratacaoActiva === '1';
		formView.hidden = !activo;
		indisponivelView.hidden = activo;
		okView.hidden = true;
		document.getElementById('contratarNomeIndisponivel').textContent = btn.dataset.artistaNome || 'Este artista';

		overlay.classList.add('active');
		overlay.setAttribute('aria-hidden', 'false');
		document.body.classList.add('contratar-aberto');

		// só depois de o modal estar visível
		document.getElementById(activo ? 'cNome' : 'contratarClose').focus();
	}

    function fechar() {
        overlay.classList.remove('active');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('contratar-aberto');

        // repõe o estado inicial
        form.reset();
        formView.hidden = false;
        okView.hidden = true;
        erroEl.hidden = true;
        submitBtn.disabled = false;
		
		document.getElementById('cContador').textContent = '0';
		
		indisponivelView.hidden = true;

        if (ultimoFoco) ultimoFoco.focus();
    }

    document.addEventListener('click', function (e) {
        const abrirBtn = e.target.closest('.js-contratar-abrir');
        if (abrirBtn) {
            abrir(abrirBtn);
            return;
        }
        if (e.target.closest('#contratarClose, .js-contratar-fechar') || e.target === overlay) {
            fechar();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('active')) fechar();
    });
	
	document.getElementById('cTelefone').addEventListener('input', function () {
		this.value = this.value.replace(/[^0-9+ ()\-]/g, '');
	});
	
	// Ao sair do campo, rejeita datas passadas escritas à mão
	dataInput.addEventListener('blur', function () {
		if (this.value && this.value < this.min) {
			this.value = '';
			erroEl.textContent = 'A data do evento não pode ser no passado.';
			erroEl.hidden = false;
		} else {
			erroEl.hidden = true;
		}
	});
	
	const mensagemInput = document.getElementById('cMensagem');
	const contadorEl    = document.getElementById('cContador');

	mensagemInput.addEventListener('input', function () {
		contadorEl.textContent = this.value.length;
	});

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!form.reportValidity()) return;

        erroEl.hidden = true;
        submitBtn.disabled = true;

        try {
            const dados = new URLSearchParams(new FormData(form));
			
			const res = await fetch('/artista/contratar', {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: dados,
			});

			const json = await res.json().catch(() => null);
			if (!res.ok || !json?.ok) {
				throw new Error(json?.erro || 'Não foi possível enviar o pedido.');
			}

            formView.hidden = true;
            okView.hidden = false;
			
        } catch (err) {
            erroEl.textContent = err.message || 'Ocorreu um erro. Tenta novamente.';
            erroEl.hidden = false;
        } finally {
            submitBtn.disabled = false;
        }
    });
})();