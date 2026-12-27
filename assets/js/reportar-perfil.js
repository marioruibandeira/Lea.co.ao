(function () {
    const overlay = document.getElementById('reportarOverlay');
    if (!overlay) return;

    const form     = document.getElementById('reportarForm');
    const formView = document.getElementById('reportarFormView');
    const okView   = document.getElementById('reportarOkView');
    const erroEl   = document.getElementById('reportarErro');
    const botao    = document.getElementById('reportarSubmit');

    function pedirLogin() {
        document.getElementById('loginNecessarioOverlay').classList.add('active');
    }

    function fechar() {
        overlay.classList.remove('active');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('contratar-aberto');
    }

    document.addEventListener('click', function (e) {
        const link = e.target.closest('.js-reportar-abrir');
        if (link) {
            e.preventDefault();
            if (link.dataset.logado !== '1') return pedirLogin();

            formView.hidden = false;
            okView.hidden = true;
            erroEl.hidden = true;
            overlay.classList.add('active');
            overlay.setAttribute('aria-hidden', 'false');
            document.body.classList.add('contratar-aberto');
            document.getElementById('rTipo').focus();
            return;
        }
        if (e.target.closest('.js-reportar-fechar') || e.target === overlay) fechar();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('active')) fechar();
    });
	
	const descricao = document.getElementById('rDescricao');
	const contador  = document.getElementById('rContador');
	const fonte     = document.getElementById('rFonte');

	descricao.addEventListener('input', function () {
		contador.textContent = this.value.length;
	});

	function urlValida(v) {
		if (/\s/.test(v)) return false;
		try {
			const u = new URL(/^https?:\/\//i.test(v) ? v : 'https://' + v);
			return !u.username && !u.password &&
				/^([a-z0-9]([a-z0-9\-]*[a-z0-9])?\.)+([a-z]{2,}|xn--[a-z0-9\-]+)$/i.test(u.hostname);
		} catch { return false; }
	}

	fonte.addEventListener('input', function () {
		const v = this.value.trim();
		this.setCustomValidity(v && !urlValida(v) ? 'Escreve um link válido, por exemplo https://exemplo.com' : '');
	});

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        erroEl.hidden = true;
        botao.disabled = true;

        try {
            const res = await fetch('/artista/reportar', {
                method: 'POST',
                body: new URLSearchParams(new FormData(form)),
            });
            const json = await res.json().catch(() => null);
            if (res.status === 401) { fechar(); return pedirLogin(); }
            if (!res.ok || !json?.ok) {
                throw new Error(json?.erro || 'Não foi possível enviar o reporte.');
            }
            form.reset();
			contador.textContent = '0';
            formView.hidden = true;
            okView.hidden = false;
        } catch (err) {
            erroEl.textContent = err.message;
            erroEl.hidden = false;
        } finally {
            botao.disabled = false;
        }
    });
})();