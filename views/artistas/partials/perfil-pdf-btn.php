<?php
/**
 * COMPONENTE: Barra "Perfil em PDF" (premium) + modal de venda — TEMPLATE
 * CSS: /assets/css/componentes/perfil-pdf-btn.css
 * JS:  /assets/js/portfolio-pro.js
 *
 * Uso na página do artista (acima da linha dos botões):
 *
 *   require_once __DIR__ . '/perfil-pdf-btn.php';
 *   $pdfAtivo = false;   // TODO: mais tarde = é o dono do perfil E tem plano ativo
 *   renderPerfilPdfBtn($artista, $pdfAtivo);
 *
 * E, UMA vez, perto do fim da página (junto dos outros modais):
 *
 *   renderPortfolioProModal();
 *
 * Estados da barra:
 *   $ativo = true   -> botão real "Gerar PDF" (artista com plano ativo)
 *   $ativo = false  -> linha "És este artista? Descobre o Portfólio PRO" + modal de venda
 *
 * Modal de venda: por agora a compra é SIMULADA (nada é gravado nem cobrado).
 * Quando a loja existir: renderPortfolioProModal(['simulacao' => false, 'checkoutUrl' => '/loja/...']).
 */

if (!function_exists('renderPerfilPdfBtn')) {

    function renderPerfilPdfBtn(array $artista, bool $ativo = true, ?string $url = null): void
    {
        $id = (int) $artista['artID'];

        if ($ativo) {
            $url = $url ?: '/artista/pdf/' . $id;
            ?>
            <div class="pdf-barra">
                <div class="pdf-barra-info">
                    <i class="ti ti-file-type-pdf"></i>
                    <div>
                        <strong>Perfil em PDF</strong>
                        <span>O teu currículo artístico, pronto para enviar a quem te quer contratar</span>
                    </div>
                </div>
                <a class="btn-pdf" href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener"
                   data-artista-id="<?= $id ?>">
                    <i class="ti ti-crown"></i> Gerar PDF <span class="btn-pdf-pro">PRO</span>
                </a>
            </div>
            <?php
            return;
        }
        ?>
        <div class="pdf-barra pdf-barra-venda">
            <div class="pdf-barra-info">
                <i class="ti ti-file-type-pdf"></i>
                <div>
                    <strong>És este artista? Descobre o Portfólio PRO</strong>
                    <span>O teu currículo artístico em PDF, pronto para enviar a quem te quer contratar</span>
                </div>
            </div>
            <button type="button" class="btn-pdf js-pro-abrir"
                    data-artista-id="<?= $id ?>"
                    data-artista-nome="<?= htmlspecialchars($artista['nomeA']) ?>">
                <i class="ti ti-crown"></i> Descobrir <span class="btn-pdf-pro">PRO</span>
            </button>
        </div>
        <?php
    }
}

if (!function_exists('renderPortfolioProModal')) {

    /**
     * Opções:
     *   simulacao   (bool)   true = compra simulada, nada é cobrado
     *   checkoutUrl (string) destino quando a simulação estiver desligada (a loja)
     *   planos      (array)  lista de planos; os valores por defeito são EXEMPLOS
     */
    function renderPortfolioProModal(array $opcoes = []): void
    {
        $simulacao   = $opcoes['simulacao'] ?? true;
        $checkoutUrl = $opcoes['checkoutUrl'] ?? '/loja';
        $planos      = $opcoes['planos'] ?? [
            ['id' => '1m',  'nome' => '1 mês',    'preco' => 'Kz 5.000',  'nota' => 'Para experimentar'],
            ['id' => '12m', 'nome' => '12 meses', 'preco' => 'Kz 45.000', 'nota' => 'Melhor valor'],
        ];
        ?>
        <div class="pro-overlay" id="proOverlay" aria-hidden="true"
             data-simulacao="<?= $simulacao ? '1' : '0' ?>"
             data-checkout="<?= htmlspecialchars($checkoutUrl) ?>">
            <div class="pro-modal" role="dialog" aria-modal="true" aria-labelledby="proTitulo">
                <button type="button" class="pro-close" id="proClose" aria-label="Fechar"><i class="ti ti-x"></i></button>

                <!-- Venda -->
                <div id="proVendaView">
                    <?php if ($simulacao): ?>
                        <div class="pro-teste">MODO DE TESTE — nenhum pagamento é feito</div>
                    <?php endif; ?>

                    <div class="pro-header">
                        <div class="pro-icon"><i class="ti ti-crown"></i></div>
                        <div>
                            <h3 id="proTitulo">Portfólio PRO</h3>
                            <p>Para <strong id="proNome">o teu perfil</strong></p>
                        </div>
                    </div>

                    <ul class="pro-beneficios">
                        <li><i class="ti ti-circle-check"></i> Portfólio artístico completo em PDF: capa, biografia, obra, galeria, atuações e prémios</li>
                        <li><i class="ti ti-circle-check"></i> Contactos e redes sociais incluídos</li>
                        <li><i class="ti ti-circle-check"></i> Sempre atualizado: gera um PDF novo quando quiseres</li>
                        <li><i class="ti ti-circle-check"></i> Pronto a enviar a promotores e contratantes</li>
                    </ul>

                    <div class="pro-planos" role="radiogroup" aria-label="Escolhe o plano">
                        <?php foreach ($planos as $i => $p): ?>
                            <label class="pro-plano">
                                <input type="radio" name="plano" value="<?= htmlspecialchars($p['id']) ?>" <?= $i === 0 ? 'checked' : '' ?>>
                                <span class="pro-plano-box">
                                    <strong><?= htmlspecialchars($p['nome']) ?></strong>
                                    <em><?= htmlspecialchars($p['preco']) ?></em>
                                    <small><?= htmlspecialchars($p['nota'] ?? '') ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="pro-submit" id="proComprar">
                        <i class="ti ti-shopping-cart"></i>
                        <?= $simulacao ? 'Simular compra' : 'Continuar para pagamento' ?>
                    </button>
                    <p class="pro-nota">Depois da confirmação, o Portfólio PRO fica ativo no teu perfil.</p>
                </div>

                <!-- Confirmação (só na simulação) -->
                <div id="proOkView" class="pro-ok" hidden>
                    <div class="pro-ok-icon"><i class="ti ti-check"></i></div>
                    <h3>Compra simulada</h3>
                    <p>Em produção, este passo leva ao pagamento na loja. Nada foi cobrado nem gravado.</p>
                    <button type="button" class="pro-submit js-pro-fechar">Fechar</button>
                </div>
            </div>
        </div>
        <?php
    }
}