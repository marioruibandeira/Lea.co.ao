<?php
/**
 * COMPONENTE: Contratar artista (botão + modal)  — TEMPLATE
 * CSS: /assets/css/componentes/contratar-artista.css
 * JS:  /assets/js/contratar-artista.js
 * O botão leva o id e o nome do artista; o modal (único) usa-os ao abrir.
 */

if (!function_exists('renderContratarBtn')) 
{
    function renderContratarBtn(array $artista, string $texto = 'Contrata este artista', string $classe = 'btn-contratar', bool $activo = false): void
	{
		?>
		<button type="button" class="<?= htmlspecialchars($classe) ?> js-contratar-abrir"
				data-artista-id="<?= (int) $artista['artID'] ?>"
				data-artista-nome="<?= htmlspecialchars($artista['nomeA']) ?>"
				data-contratacao-activa="<?= $activo ? '1' : '0' ?>">
			<i class="ti ti-briefcase"></i> <?= htmlspecialchars($texto) ?>
		</button>
		<?php
	}
}

if (!function_exists('renderContratarModal')) 
{

    function renderContratarModal(array $tiposEventos = []): void
    {
        ?>
			<div class="contratar-overlay" id="contratarOverlay" aria-hidden="true">
				<div class="contratar-modal" role="dialog" aria-modal="true" aria-labelledby="contratarTitulo">
					<button type="button" class="contratar-close" id="contratarClose" aria-label="Fechar"><i class="ti ti-x"></i></button>

					<!-- Formulário -->
					<div id="contratarFormView">
						<div class="contratar-header">
							<div class="contratar-icon"><i class="ti ti-briefcase"></i></div>
							<div>
								<h3 id="contratarTitulo">Contratar <span id="contratarNome">este artista</span></h3>
								<p>Conta-nos sobre o teu evento. O representante do artista entrará em contacto contigo.</p>
							</div>
						</div>

						<form id="contratarForm">
							<input type="hidden" name="artista_id" id="contratarArtistaId" value="">

							<div class="contratar-field">
								<label for="cNome">Nome completo *</label>
								<input type="text" id="cNome" name="nome" required maxlength="100" autocomplete="name">
							</div>

							<div class="contratar-row">
								<div class="contratar-field">
									<label for="cEmail">Email *</label>
									<input type="email" id="cEmail" name="email" required maxlength="120" autocomplete="email"
									   pattern="[A-Za-z0-9_%+\-]+(\.[A-Za-z0-9_%+\-]+)*@([A-Za-z0-9]([A-Za-z0-9\-]*[A-Za-z0-9])?\.)+[A-Za-z]{2,}"
									   title="Escreve um email válido, por exemplo nome@dominio.com">
								</div>
								<div class="contratar-field">
									<label for="cTelefone">Telefone / WhatsApp *</label>
									<input type="tel" id="cTelefone" name="telefone" required maxlength="25" autocomplete="tel" placeholder="+244 ..." inputmode="tel" pattern="\+?[0-9 \(\)\-]{9,25}" title="Usa apenas números, com pelo menos 9 caracteres">
								</div>
							</div>

							<div class="contratar-row">
								<div class="contratar-field">
									<label for="cTipo">Tipo de evento *</label>
									<select id="cTipo" name="tipo_evento_id" required>
										<option value="">Seleciona…</option>
										<?php foreach ($tiposEventos as $tipo): ?>
											<option value="<?= (int) $tipo['id'] ?>"><?= htmlspecialchars($tipo['nome']) ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="contratar-field">
									<label for="cData">Data prevista</label>
									<input type="date" id="cData" name="data_evento">
								</div>
							</div>

							<div class="contratar-row">
								<div class="contratar-field">
									<label for="cLocal">Local (cidade / província)</label>
									<input type="text" id="cLocal" name="local_evento" maxlength="100">
								</div>
								<div class="contratar-field">
									<label for="cOrcamento">Orçamento (Kz)</label>
									<input type="number" id="cOrcamento" name="orcamento" min="0" step="1000" placeholder="Opcional">
								</div>
							</div>

							<div class="contratar-field">
								<label for="cMensagem">Mensagem</label>
								<textarea id="cMensagem" name="mensagem" rows="4" maxlength="1000" placeholder="Detalhes do evento, duração, número de convidados…"></textarea>
								<div class="contratar-contador"><span id="cContador">0</span> / 1000</div>
							</div>

							<label class="contratar-check">
								<input type="checkbox" name="consentimento" required>
								<span>Aceito que os meus dados sejam usados para contactar o artista e responder a este pedido.</span>
							</label>

							<div class="contratar-erro" id="contratarErro" hidden></div>

							<button type="submit" class="contratar-submit" id="contratarSubmit">
								<i class="ti ti-send"></i> Enviar pedido
							</button>
						</form>
					</div>
					
					<!-- Serviço indisponível -->
					<div id="contratarIndisponivelView" class="contratar-ok" hidden>
						<div class="contratar-icon" style="margin:0 auto 14px;"><i class="ti ti-lock"></i></div>
						<h3>Contratação ainda não disponível</h3>
						<p><strong id="contratarNomeIndisponivel"></strong> ainda não tem este serviço activo na LEA.</p>
						<p><strong>És o dono deste perfil?</strong> Activa o plano Premium para receberes pedidos de contratação.</p>
						<a href="#" class="contratar-submit" style="text-decoration:none;box-sizing:border-box;margin-bottom:8px;">Activar Premium</a>
						<button type="button" class="contratar-close-texto js-contratar-fechar" style="background:none;border:none;color:var(--lea-muted);cursor:pointer;">Fechar</button>
					</div>

					<!-- Confirmação -->
					<div id="contratarOkView" class="contratar-ok" hidden>
						<div class="contratar-ok-icon"><i class="ti ti-check"></i></div>
						<h3>Pedido enviado!</h3>
						<p>O teu pedido foi enviado. O representante do artista poderá contactar-te em breve.</p>
						<button type="button" class="contratar-submit js-contratar-fechar">Fechar</button>
					</div>
				</div>
			</div>
        <?php
    }
}