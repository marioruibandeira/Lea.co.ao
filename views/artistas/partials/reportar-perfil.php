<?php
function renderReportarModal(array $artista): void
{
	?>
	<div class="contratar-overlay" id="reportarOverlay" aria-hidden="true">
		<div class="contratar-modal" role="dialog" aria-modal="true" aria-labelledby="reportarTitulo">
			<button type="button" class="contratar-close js-reportar-fechar" id="reportarClose" aria-label="Fechar"><i class="ti ti-x"></i></button>

			<div id="reportarFormView">
				<div class="contratar-header">
					<div class="contratar-icon"><i class="ti ti-alert-circle"></i></div>
					<div>
						<h3 id="reportarTitulo">Reportar informação</h3>
						<p>Ajuda-nos a corrigir o perfil de <?= htmlspecialchars($artista['nomeA']) ?>.</p>
					</div>
				</div>

				<form id="reportarForm">
					<input type="hidden" name="artista_id" value="<?= (int) $artista['artID'] ?>">

					<div class="contratar-field">
						<label for="rTipo">O que está errado? *</label>
						<select id="rTipo" name="tipo_erro" required>
							<option value="">Seleciona…</option>
							<option value="biografia">Biografia</option>
							<option value="dados_pessoais">Dados pessoais</option>
							<option value="obra">Música ou obra</option>
							<option value="foto">Foto</option>
							<option value="referencias">Referências</option>
							<option value="outro">Outro</option>
						</select>
					</div>

					<div class="contratar-field">
						<label for="rDescricao">Qual é a correcção? *</label>
						<textarea id="rDescricao" name="descricao" rows="4" required minlength="10" maxlength="1000"></textarea>
						<div class="contratar-contador"><span id="rContador">0</span> / 1000</div>
					</div>

					<div class="contratar-field">
						<label for="rFonte">Link da fonte *</label>
						<input type="text" id="rFonte" name="fonte" required maxlength="490" inputmode="url"
							   placeholder="https://exemplo.com/artigo">
					</div>

					<div class="contratar-erro" id="reportarErro" hidden></div>
					<button type="submit" class="contratar-submit" id="reportarSubmit"><i class="ti ti-send"></i> Enviar reporte</button>
				</form>
			</div>

			<div id="reportarOkView" class="contratar-ok" hidden>
				<div class="contratar-ok-icon"><i class="ti ti-check"></i></div>
				<h3>Obrigado!</h3>
				<p>O teu reporte foi registado e vai ser analisado.</p>
				<button type="button" class="contratar-submit js-reportar-fechar">Fechar</button>
			</div>
		</div>
	</div>
	<?php
}