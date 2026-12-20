<?php
/**
 * TEMPLATE do PDF: Portfólio artístico
 * Guardar em: views/artistas/pdf/portfolio.php
 * Usado por ArtistaController::pdf()
 *
 * A Dompdf só entende CSS 2.1: sem flex, grid, gradientes nem object-fit.
 * Por isso o desenho usa tabelas e blocos simples.
 *
 * Variáveis recebidas do controller:
 *   $artista, $fotoUri, $bioTexto, $dadosPessoais, $contactos, $urlPerfil, $dataGeracao
 */
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Duração: traço quando não há valor real ("00:00", "00:00:00", "0"...), como no ano
$duracao = fn($d) => (trim((string) $d, " 0:.") !== '') ? trim((string) $d) : '—';

// Qualquer outra célula de tabela: traço quando está vazia
$traco = fn($v) => (trim((string) $v) !== '') ? $v : '—';

// Miniatura de uma linha de tabela: a imagem ou, se não houver, um quadrado cinzento com a inicial do título
$miniatura = function (?string $uri, ?string $titulo, bool $video = false) use ($e): string {
    if (!empty($uri)) {
        return '<img src="' . $uri . '" alt="">';
    }
    $inicial = mb_strtoupper(mb_substr(trim((string) $titulo), 0, 1, 'UTF-8'), 'UTF-8');
    return '<table class="sem-capa' . ($video ? ' sem-capa-video' : '') . '" cellspacing="0" cellpadding="0"><tr><td>' . $e($inicial) . '</td></tr></table>';
};

// Quadro cinzento com a inicial, para obras e ornamentos sem imagem (a mesma caixa de 170 px das imagens)
$semImagem = function (?string $titulo, int $larg = 170, int $alt = 120) use ($e): string {
    $inicial = mb_strtoupper(mb_substr(trim((string) $titulo), 0, 1, 'UTF-8'), 'UTF-8');
    return '<table class="sem-obra" cellspacing="0" cellpadding="0" style="width:' . $larg . 'px; height:' . $alt . 'px;"><tr>'
         . '<td style="width:' . $larg . 'px; height:' . $alt . 'px;">' . $e($inicial) . '</td></tr></table>';
};

// Tamanho de uma imagem embutida (data URI): [largura, altura] em px, ou null
$dimensoes = function (?string $uri): ?array {
    if (empty($uri)) { return null; }
    $info = @getimagesizefromstring((string) base64_decode(substr($uri, (int) strpos($uri, ',') + 1)));
    return ($info && $info[0] > 0 && $info[1] > 0) ? [$info[0], $info[1]] : null;
};
// Imagem inteira, a caber numa caixa de $caixa x $caixa px (sem deformar nem passar o tamanho)
$caber = function (?string $uri, int $caixa) use ($dimensoes): string {
    $d = $dimensoes($uri);
    if (!$d) { return 'width:' . $caixa . 'px;'; }
    $esc = min($caixa / $d[0], $caixa / $d[1], 1);
    return 'width:' . (int) round($d[0] * $esc) . 'px; height:' . (int) round($d[1] * $esc) . 'px;';
};
// Imagem a cobrir uma moldura de $larg x $alt px (recorta o excesso, mais pelo fundo do que pelo topo)
$cobrir = function (?string $uri, int $larg, int $alt) use ($dimensoes): string {
    $d = $dimensoes($uri);
    if (!$d) { return 'width:' . $larg . 'px;'; }
    $esc = max($larg / $d[0], $alt / $d[1]);
    $w = (int) round($d[0] * $esc);
    $h = (int) round($d[1] * $esc);
    return 'width:' . $w . 'px; height:' . $h . 'px; margin-left:-' . (int) round(($w - $larg) / 2) . 'px; margin-top:-' . (int) round(($h - $alt) / 4) . 'px;';
};

$anoReg = (!empty($artista['anoreg']) && strtotime($artista['anoreg']))
    ? date('Y', strtotime($artista['anoreg']))
    : '—';

// Iniciais do artista, para a capa quando não há foto
$palavrasNome = preg_split('/\s+/u', trim((string) ($artista['nomeA'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$iniciaisArtista = '';
foreach (array_slice($palavrasNome, 0, 2) as $palavra) {
    $iniciaisArtista .= mb_strtoupper(mb_substr($palavra, 0, 1, 'UTF-8'), 'UTF-8');
}

// Foto na moldura de 105x105 px: retrato = ajusta pela largura (mostra o topo); paisagem = ajusta pela altura e centra
$fotoEstilo = 'width:105px;';
if (!empty($fotoUri) && ($fotoTam = @getimagesizefromstring((string) base64_decode(substr($fotoUri, (int) strpos($fotoUri, ',') + 1)))) && $fotoTam[1] > 0) {
    if ($fotoTam[0] > $fotoTam[1]) {
        $fotoLargura = (int) round(105 * $fotoTam[0] / $fotoTam[1]);
        $fotoEstilo  = 'height:105px; width:' . $fotoLargura . 'px; margin-left:-' . (int) round(($fotoLargura - 105) / 2) . 'px;';
    }
}

// Cor do portfólio = cor da categoria do artista (as mesmas das categorias do site)
$categoriaCor = strtr(mb_strtolower(trim((string) ($artista['categoria'] ?? ''))), [
    'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e',
    'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c',
]);
$cores = [
    'musica' => '#1D9E75', 'danca' => '#534AB7', 'pintura' => '#C07A1A', 'escultura' => '#3B7DD8',
    'teatro' => '#9D174D', 'literatura' => '#2563B0', 'cinema' => '#1A4A8A', 'fotografia' => '#374151',
    'banda desenhada' => '#534AB7', 'video games' => '#1D9E75', 'arte digital' => '#3B7DD8',
];
$cor = $cores[$categoriaCor] ?? '#2563B0'; // sem categoria: o azul da LEA

$linhaCategoria = implode('  ·  ', array_filter([
    $artista['categoria'] ?? '',
    $artista['provincia'] ?? '',
]));
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<title>Portfólio — <?= $e($artista['nomeA']) ?></title>
<style>
    @page { margin: 28px 36px 60px 36px; }

    /* Letra do site: DM Sans no texto, Sora nos títulos e números (a DejaVu Sans fica de reserva) */
    body {
        font-family: 'DM Sans', 'DejaVu Sans', sans-serif;
        font-size: 10.5px; line-height: 1.5; color: #1F2937;
    }
    .nome, .stats .num, .sec { font-family: 'Sora', 'DejaVu Sans', sans-serif; }

    /* Faixa do topo (ocupa a largura toda da página) */
    .banda {
        background: <?= $cor ?>; color: #FFFFFF;
        padding: 24px 36px;
        margin: -28px -36px 18px -36px;
    }
    /* Moldura da foto: recorta a imagem num círculo (para quadrada, troca o border-radius por 0) */
    .foto-moldura { width: 105px; height: 105px; overflow: hidden; border: 3px solid #FFFFFF; border-radius: 55px; }
    .nome { font-size: 24px; font-weight: bold; color: #FFFFFF; margin: 0 0 4px 0; }
    .prof { font-size: 12px; color: #FFFFFF; margin: 0 0 4px 0; }
    .cat  { font-size: 9px;  color: #F3F4F6; }

    /* Números */
    .stats { width: 100%; border-collapse: collapse; }
    .stats td {
        width: 33%; text-align: center; padding: 10px 4px;
        border: 1px solid #E5E7EB; background: #F9FAFB;
    }
    .stats .num { font-size: 16px; font-weight: bold; color: <?= $cor ?>; }
    .stats .lbl { font-size: 8px; color: #6B7280; text-transform: uppercase; letter-spacing: 1px; }

    /* Títulos de secção */
    .sec {
        font-size: 11px; font-weight: bold; color: <?= $cor ?>;
        text-transform: uppercase; letter-spacing: 1px;
        border-bottom: 2px solid <?= $cor ?>;
        padding-bottom: 3px; margin: 20px 0 10px 0;
        page-break-after: avoid;
    }

    p.bio { text-align: justify; line-height: 1.6; margin: 0 0 8px 0; }
    .bio-mais { font-size: 9px; color: #6B7280; margin: 2px 0 0 0; }
    .bio-mais a { color: <?= $cor ?>; text-decoration: none; }

    .tab { width: 100%; border-collapse: collapse; }
    .tab td { padding: 5px 0; border-bottom: 1px solid #F3F4F6; vertical-align: top; }
    .tab .k { width: 140px; color: #6B7280; font-weight: bold; }

    /* Listas em tabela (atuações e outras secções) */
    .lista { width: 100%; border-collapse: collapse; }
    thead { display: table-header-group; }
    /* o cabeçalho nunca fica sozinho no fim da página: a Dompdf recua e leva o título e o cabeçalho para a página seguinte */
    thead, thead tr { page-break-after: avoid; }
    .lista th {
        text-align: left; font-size: 8px; color: #6B7280;
        text-transform: uppercase; letter-spacing: 1px;
        padding: 4px 6px 4px 0; border-bottom: 1px solid #E5E7EB;
    }
    .lista td { padding: 5px 6px 5px 0; border-bottom: 1px solid #F3F4F6; vertical-align: top; }
    .lista tr { page-break-inside: avoid; }
    .lista .data { width: 70px; color: #6B7280; white-space: nowrap; }
    .lista-capas td { vertical-align: middle; }
    .lista .capa { width: 46px; }
    .lista .capa img { width: 40px; }
    .lista .capa-video { width: 72px; }
    .lista .capa-video img { width: 64px; }
    .sem-capa { width: 40px; height: 40px; background: #E5E7EB; border-collapse: collapse; }
    .lista .sem-capa td {
        width: 40px; height: 40px; padding: 0; border: 0; background: #E5E7EB; color: #9CA3AF;
        text-align: center; vertical-align: middle;
        font-family: 'Sora', 'DejaVu Sans', sans-serif; font-size: 14px; font-weight: bold;
    }
    .sem-capa-video, .lista .sem-capa-video td { width: 64px; height: 36px; }
    .sem-obra { background: #E5E7EB; border-collapse: collapse; }
    .galeria .sem-obra td {
        padding: 0; border: 0; background: #E5E7EB; color: #9CA3AF; text-align: center; vertical-align: middle;
        font-family: 'Sora', 'DejaVu Sans', sans-serif; font-size: 30px; font-weight: bold;
    }
    /* capa sem foto: círculo claro com as iniciais, na cor da categoria */
    .foto-moldura.sem-foto { background: #F3F4F6; }
    .foto-moldura.sem-foto table { width: 99px; height: 99px; border-collapse: collapse; }
    .foto-moldura.sem-foto td {
        width: 99px; height: 99px; padding: 0; text-align: center; vertical-align: middle;
        font-family: 'Sora', 'DejaVu Sans', sans-serif; font-size: 34px; font-weight: bold; color: <?= $cor ?>;
    }
    .lista a { color: <?= $cor ?>; text-decoration: none; }
    .subsec { font-size: 10px; font-weight: bold; color: #374151; margin: 12px 0 4px 0; page-break-after: avoid; }
    .lista .nota { font-size: 8.5px; color: #6B7280; margin-top: 2px; line-height: 1.4; }
    .lista .verso { font-size: 8.5px; color: #6B7280; font-style: italic; margin-top: 2px; line-height: 1.4; }

    /* Grelha de obras (artes plásticas) */
    .galeria { width: 100%; border-collapse: collapse; }
    .galeria td { width: 33%; padding: 0 8px 12px 0; vertical-align: top; }
    .galeria tr { page-break-inside: avoid; }
    .galeria img { border: 1px solid #E5E7EB; }
    .galeria-4 td { width: 25%; }
    .foto-quadro { width: 165px; height: 105px; overflow: hidden; border: 1px solid #E5E7EB; }
    .foto-quadro img { border: 0; }
    .obra-titulo { font-size: 9px; font-weight: bold; margin-top: 4px; }
    .obra-info { font-size: 8px; color: #6B7280; line-height: 1.4; }

    /* Frases do artista */
    .frase {
        margin: 0 0 8px 0; padding: 4px 0 4px 10px;
        border-left: 3px solid <?= $cor ?>;
        font-style: italic; color: #374151; line-height: 1.5;
        page-break-inside: avoid;
    }
    .frase small {
        display: block; margin-top: 2px;
        font-style: normal; font-size: 8px; color: #9CA3AF;
        text-transform: uppercase; letter-spacing: 1px;
    }

    /* Código QR, no fundo da última página */
    .qr-fim {
        position: absolute; bottom: 0; left: 0; right: 0;
        border-top: 2px solid <?= $cor ?>; background: #F9FAFB; padding: 10px 14px;
    }
    .qr-titulo { font-family: 'Sora', 'DejaVu Sans', sans-serif; font-size: 12px; font-weight: bold; color: <?= $cor ?>; margin: 0 0 4px 0; }
    .qr-texto { font-size: 9.5px; color: #4B5563; line-height: 1.5; margin: 0 0 4px 0; }
    .qr-link { font-size: 8.5px; color: #6B7280; }

    /* Rodapé repetido em todas as páginas */
    .rodape {
        position: fixed; bottom: -30px; left: 0; right: 0;
        border-top: 1px solid #E5E7EB; padding-top: 6px;
        font-size: 7.5px; color: #9CA3AF; text-align: center;
    }
</style>
</head>
<body>

<div class="rodape">
    Portfólio artístico de <?= $e($artista['nomeA']) ?> · LEA — Plataforma Angolana de Artes ·
    <?= $e($urlPerfil) ?> · gerado em <?= $e($dataGeracao) ?>
</div>

<!-- Capa -->
<div class="banda">
    <table width="100%" cellspacing="0" cellpadding="0">
        <tr>
            <?php if (!empty($fotoUri)): ?>
                <td width="125" valign="middle"><div class="foto-moldura"><img style="<?= $fotoEstilo ?>" src="<?= $fotoUri ?>" alt=""></div></td>
            <?php elseif ($iniciaisArtista !== ''): ?>
                <td width="125" valign="middle"><div class="foto-moldura sem-foto"><table cellspacing="0" cellpadding="0"><tr><td><?= $e($iniciaisArtista) ?></td></tr></table></div></td>
            <?php endif; ?>
            <td valign="middle">
                <div class="nome"><?= $e($artista['nomeA']) ?></div>
                <?php if (!empty($artista['prof'])): ?>
                    <div class="prof"><?= $e($artista['prof']) ?></div>
                <?php endif; ?>
                <?php if ($linhaCategoria !== ''): ?>
                    <div class="cat"><?= $e($linhaCategoria) ?></div>
                <?php endif; ?>
            </td>
        </tr>
    </table>
</div>

<!-- Percurso na LEA -->
<table class="stats">
    <tr>
        <td><div class="num"><?= number_format((int) ($artista['visua'] ?? 0), 0, ',', '.') ?></div><div class="lbl">Visitas</div></td>
        <td><div class="num"><?= number_format((int) ($artista['fans'] ?? 0), 0, ',', '.') ?></div><div class="lbl">Seguidores</div></td>
        <td><div class="num"><?= $e($anoReg) ?></div><div class="lbl">Na LEA desde</div></td>
    </tr>
</table>

<?php if ($bioTexto !== ''): ?>
    <div class="sec">Sobre o artista</div>
    <?php foreach (preg_split("/\n{2,}/", $bioTexto) as $paragrafo): ?>
        <p class="bio"><?= nl2br($e(trim($paragrafo))) ?></p>
    <?php endforeach; ?>
    <?php if (!empty($bioCortada)): ?>
        <p class="bio-mais">Biografia completa em <a href="<?= $e($urlPerfil) ?>"><?= $e(preg_replace('#^https?://#i', '', $urlPerfil)) ?></a></p>
    <?php endif; ?>
<?php endif; ?>

<?php if (!empty($dadosPessoais)): ?>
    <div class="sec">Dados pessoais</div>
    <table class="tab">
        <?php foreach ($dadosPessoais as $rotulo => $valor): ?>
            <tr><td class="k"><?= $e($rotulo) ?></td><td><?= $e($valor) ?></td></tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php $secoes = []; // cada secção é guardada e só no fim é escrita, na ordem certa ?>
<?php ob_start(); ?>
<?php if (!empty($albuns)):
    $temCapas = !empty(array_filter(array_column($albuns, 'capaUri')));
?>
    <div class="sec">Discografia</div>
    <table class="lista lista-capas">
        <thead><tr>
            <?php if ($temCapas): ?><th></th><?php endif; ?>
            <th>Ano</th><th>Título</th><th>Formato</th><th>Género</th><th>Faixas</th>
        </tr></thead>
        <?php foreach ($albuns as $al):
            $dataAlbum = $al['d_data'] ?? '';
            $anoAlbum  = ((int) ($al['d_ano'] ?? 0)) > 1900
                ? (int) $al['d_ano']
                : (($dataAlbum !== '' && $dataAlbum !== '0000-00-00' && strtotime($dataAlbum)) ? date('Y', strtotime($dataAlbum)) : '—');
        ?>
            <tr>
                <?php if ($temCapas): ?>
                    <td class="capa"><?= $miniatura($al['capaUri'] ?? null, $al['d_nome'] ?? '') ?></td>
                <?php endif; ?>
                <td class="data"><?= $e($anoAlbum) ?></td>
                <td><strong><?= $e($al['d_nome']) ?></strong></td>
                <td><?= $e($traco($al['formato'] ?? '')) ?></td>
                <td><?= $e($traco($al['genero_nome'] ?? '')) ?></td>
                <td><?= !empty($al['total_faixas']) ? (int) $al['total_faixas'] : '—' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['discografia'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($musicas)):
    $temCapasMusicas = !empty(array_filter(array_column($musicas, 'capaUri')));
?>
    <div class="sec">Músicas</div>
    <table class="lista lista-capas">
        <thead><tr>
            <?php if ($temCapasMusicas): ?><th></th><?php endif; ?>
            <th>Ano</th><th>Título</th><th>Género</th>
        </tr></thead>
        <?php foreach ($musicas as $mu):
            $anoMusica = ((int) ($mu['ano'] ?? 0)) > 1900 ? (int) $mu['ano'] : '—';
        ?>
            <tr>
                <?php if ($temCapasMusicas): ?>
                    <td class="capa"><?= $miniatura($mu['capaUri'] ?? null, $mu['titulo'] ?? '') ?></td>
                <?php endif; ?>
                <td class="data"><?= $e($anoMusica) ?></td>
                <td><strong><?= $e($mu['titulo']) ?></strong></td>
                <td><?= $e($traco($mu['genero_nome'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['musicas'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($videoclipes)):
    $temMiniaturas = !empty(array_filter(array_column($videoclipes, 'capaUri')));
?>
    <div class="sec">Videoclipes</div>
    <table class="lista lista-capas">
        <thead><tr>
            <?php if ($temMiniaturas): ?><th></th><?php endif; ?>
            <th>Ano</th><th>Título</th><th>Género</th><th>Duração</th>
        </tr></thead>
        <?php foreach ($videoclipes as $vc):
            $anoVideo = ((int) ($vc['ano'] ?? 0)) > 1900 ? (int) $vc['ano'] : '—';
            $ligacao  = trim((string) ($vc['videos_link'] ?? ''));
        ?>
            <tr>
                <?php if ($temMiniaturas): ?>
                    <td class="capa-video"><?= $miniatura($vc['capaUri'] ?? null, $vc['titulo_video'] ?? '', true) ?></td>
                <?php endif; ?>
                <td class="data"><?= $e($anoVideo) ?></td>
                <td>
                    <strong><?= $e($vc['titulo_video']) ?></strong>
                    <?php if (preg_match('#^https?://#i', $ligacao)): ?>
                        <div class="nota"><a href="<?= $e($ligacao) ?>">Ver vídeo</a></div>
                    <?php endif; ?>
                </td>
                <td><?= $e($traco($vc['genero_nome'] ?? '')) ?></td>
                <td><?= $e($duracao($vc['duracao'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['videoclipes'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($participacoes)):
    $temCapasPart = !empty(array_filter(array_column($participacoes, 'capaUri')));
?>
    <div class="sec">Participações e colaborações</div>
    <table class="lista lista-capas">
        <thead><tr>
            <?php if ($temCapasPart): ?><th></th><?php endif; ?>
            <th>Ano</th><th>Música</th><th>Artista</th><th>Participação</th>
        </tr></thead>
        <?php foreach ($participacoes as $pt):
            $anoPart = ((int) ($pt['musica_ano'] ?? 0)) > 1900 ? (int) $pt['musica_ano'] : '—';
        ?>
            <tr>
                <?php if ($temCapasPart): ?>
                    <td class="capa"><?= $miniatura($pt['capaUri'] ?? null, $pt['musica_titulo'] ?? '') ?></td>
                <?php endif; ?>
                <td class="data"><?= $e($anoPart) ?></td>
                <td><strong><?= $e($pt['musica_titulo']) ?></strong></td>
                <td><?= $e($traco($pt['dono_nome'] ?? '')) ?></td>
                <td><?= $e($traco($pt['tecnica_nome'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['participacoes'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($audiovisual)): ?>
    <div class="sec">Cinema e audiovisual</div>
    <?php foreach ($audiovisual as $tipoTitulo => $itens):
        $temMini = !empty(array_filter(array_column($itens, 'capaUri')));
    ?>
        <div class="subsec"><?= $e($tipoTitulo) ?></div>
        <table class="lista lista-capas">
            <thead><tr>
                <?php if ($temMini): ?><th></th><?php endif; ?>
                <th>Ano</th><th>Título</th><th>Género</th><th>Duração</th>
            </tr></thead>
            <?php foreach ($itens as $it):
                $anoItem = ((int) ($it['ano'] ?? 0)) > 1900 ? (int) $it['ano'] : '—';
                $ligItem = trim((string) ($it['videos_link'] ?? ''));
            ?>
                <tr>
                    <?php if ($temMini): ?>
                        <td class="capa-video"><?= $miniatura($it['capaUri'] ?? null, $it['titulo_video'] ?? '', true) ?></td>
                    <?php endif; ?>
                    <td class="data"><?= $e($anoItem) ?></td>
                    <td>
                        <strong><?= $e($it['titulo_video']) ?></strong>
                        <?php if (preg_match('#^https?://#i', $ligItem)): ?>
                            <div class="nota"><a href="<?= $e($ligItem) ?>">Ver vídeo</a></div>
                        <?php endif; ?>
                    </td>
                    <td><?= $e($traco($it['genero_nome'] ?? '')) ?></td>
                    <td><?= $e($duracao($it['duracao'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endforeach; ?>
<?php endif; ?>
<?php $secoes['audiovisual'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($videojogos)):
    $temCapasJogos = !empty(array_filter(array_column($videojogos, 'capaUri')));
?>
    <div class="sec">Videojogos</div>
    <table class="lista lista-capas">
        <thead><tr>
            <?php if ($temCapasJogos): ?><th></th><?php endif; ?>
            <th>Ano</th><th>Jogo</th><th>Participação</th><th>Plataforma</th>
        </tr></thead>
        <?php foreach ($videojogos as $vj):
            if (empty($vj['titulo'])) { continue; }
            $anoJogo   = ((int) ($vj['ano_lancamento'] ?? 0)) > 1900 ? (int) $vj['ano_lancamento'] : '—';
            $trailer   = trim((string) ($vj['trailer_url'] ?? ''));
        ?>
            <tr>
                <?php if ($temCapasJogos): ?>
                    <td class="capa"><?= $miniatura($vj['capaUri'] ?? null, $vj['titulo'] ?? '') ?></td>
                <?php endif; ?>
                <td class="data"><?= $e($anoJogo) ?></td>
                <td>
                    <strong><?= $e($vj['titulo']) ?></strong>
                    <?php if (!empty($vj['desenvolvedora'])): ?><div class="nota"><?= $e($vj['desenvolvedora']) ?></div><?php endif; ?>
                    <?php if (preg_match('#^https?://#i', $trailer)): ?>
                        <div class="nota"><a href="<?= $e($trailer) ?>">Ver trailer</a></div>
                    <?php endif; ?>
                </td>
                <td>
                    <?= $e((!empty($vj['funcao']) || !empty($vj['personagem'])) ? ($vj['funcao'] ?? '') : '—') ?>
                    <?php if (!empty($vj['personagem'])): ?><div class="nota">Personagem: <?= $e($vj['personagem']) ?></div><?php endif; ?>
                </td>
                <td><?= $e($traco($vj['plataforma'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['videojogos'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($artesPlasticas)): ?>
    <div class="sec">Artes plásticas</div>
    <table class="galeria">
        <?php foreach (array_chunk($artesPlasticas, 3) as $linha): ?>
            <tr>
                <?php foreach ($linha as $ap):
                    $anoObra  = ((int) ($ap['ano'] ?? 0)) > 1900 ? (int) $ap['ano'] : '';
                    $detalhes = implode(' · ', array_filter([$ap['tecnica'] ?? '', $ap['dimensao'] ?? '', $anoObra]));
                ?>
                    <td>
                        <?php if (!empty($ap['capaUri'])): ?><img style="<?= $caber($ap['capaUri'], 170) ?>" src="<?= $ap['capaUri'] ?>" alt=""><?php else: ?><?= $semImagem($ap['titulo'] ?? '') ?><?php endif; ?>
                        <div class="obra-titulo"><?= $e($ap['titulo']) ?></div>
                        <?php if ($detalhes !== ''): ?><div class="obra-info"><?= $e($detalhes) ?></div><?php endif; ?>
                    </td>
                <?php endforeach; ?>
                <?php for ($i = count($linha); $i < 3; $i++): ?><td></td><?php endfor; ?>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['artes_plasticas'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($ornamentos)): ?>
    <div class="sec">Ornamentos</div>
    <table class="galeria">
        <?php foreach (array_chunk($ornamentos, 3) as $linha): ?>
            <tr>
                <?php foreach ($linha as $orn):
                    // medidas: "30 × 20 × 10 cm" (só as que existem)
                    $medidas = array_filter([$orn['altura'] ?? 0, $orn['largura'] ?? 0, $orn['profundidade'] ?? 0], fn($v) => (float) $v > 0);
                    $medidas = array_map(fn($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ','), $medidas);
                    $medidasTxt = $medidas ? implode(' × ', $medidas) . (!empty($orn['unidade_medida']) ? ' ' . $orn['unidade_medida'] : '') : '';
                    $anoOrn  = ((int) ($orn['ano_criacao'] ?? 0)) > 1900 ? (int) $orn['ano_criacao'] : '';

                    $linha1 = implode(' · ', array_filter([$orn['tipo'] ?? '', $orn['material'] ?? '', $orn['tecnica'] ?? '']));
                    $linha2 = implode(' · ', array_filter([$medidasTxt, $anoOrn]));
                ?>
                    <td>
                        <?php if (!empty($orn['capaUri'])): ?><img style="<?= $caber($orn['capaUri'], 170) ?>" src="<?= $orn['capaUri'] ?>" alt=""><?php else: ?><?= $semImagem($orn['titulo'] ?? '') ?><?php endif; ?>
                        <div class="obra-titulo"><?= $e($orn['titulo']) ?></div>
                        <?php if ($linha1 !== ''): ?><div class="obra-info"><?= $e($linha1) ?></div><?php endif; ?>
                        <?php if ($linha2 !== ''): ?><div class="obra-info"><?= $e($linha2) ?></div><?php endif; ?>
                        <?php if (!empty($orn['funcao'])): ?><div class="obra-info"><em><?= $e($orn['funcao']) ?></em></div><?php endif; ?>
                    </td>
                <?php endforeach; ?>
                <?php for ($i = count($linha); $i < 3; $i++): ?><td></td><?php endfor; ?>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['ornamentos'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($livros)):
    $temCapasLivros = !empty(array_filter(array_column($livros, 'capaUri')));
?>
    <div class="sec">Obra literária</div>
    <table class="lista lista-capas">
        <thead><tr>
            <?php if ($temCapasLivros): ?><th></th><?php endif; ?>
            <th>Ano</th><th>Título</th><th style="width:80px">Género</th><th style="width:50px">Páginas</th>
        </tr></thead>
        <?php foreach ($livros as $lv):
            $anoLivro = ((int) ($lv['ano_pub_livro'] ?? 0)) > 1900 ? (int) $lv['ano_pub_livro'] : '—';
            $resumo   = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($lv['resumo'] ?? '')), ENT_QUOTES, 'UTF-8')));
            $resumo   = mb_strimwidth($resumo, 0, 170, '…', 'UTF-8');
        ?>
            <tr>
                <?php if ($temCapasLivros): ?>
                    <td class="capa"><?= $miniatura($lv['capaUri'] ?? null, $lv['titulo'] ?? '') ?></td>
                <?php endif; ?>
                <td class="data"><?= $e($anoLivro) ?></td>
                <td>
                    <strong><?= $e($lv['titulo']) ?></strong>
                    <?php if ($resumo !== ''): ?><div class="nota"><?= $e($resumo) ?></div><?php endif; ?>
                </td>
                <td><?= $e($traco($lv['genero_nome'] ?? '')) ?></td>
                <td><?= !empty($lv['n_paginas']) ? (int) $lv['n_paginas'] : '—' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['literaria'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($poemas)): ?>
    <div class="sec">Poesia</div>
    <table class="lista">
        <thead><tr><th>Ano</th><th>Poema</th><th>Livro e tema</th></tr></thead>
        <?php foreach ($poemas as $pm):
            $anoPoema = ((int) ($pm['ano_poesia'] ?? 0)) > 1900 ? (int) $pm['ano_poesia'] : '—';

            // só o primeiro verso, como amostra (o texto completo fica no perfil)
            $texto  = preg_replace('/<\s*(br|\/p|\/div)\s*\/?>/i', "\n", (string) ($pm['poesia'] ?? ''));
            $texto  = html_entity_decode(strip_tags($texto), ENT_QUOTES, 'UTF-8');
            $versos = preg_split('/\R+/u', trim($texto));
            $verso  = mb_strimwidth(trim($versos[0] ?? ''), 0, 110, '…', 'UTF-8');

            $livroTema = implode(' · ', array_filter([$pm['livro_titulo'] ?? '', $pm['tema_nome'] ?? '']));
        ?>
            <tr>
                <td class="data"><?= $e($anoPoema) ?></td>
                <td>
                    <strong><?= $e($pm['titulo']) ?></strong>
                    <?php if ($verso !== ''): ?><div class="verso"><?= $e($verso) ?></div><?php endif; ?>
                </td>
                <td><?= $e($traco($livroTema)) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['poesia'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($dizeres)): ?>
    <div class="sec">Frases e pensamentos</div>
    <?php foreach ($dizeres as $dz):
        $frase = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($dz['dizer'] ?? '')), ENT_QUOTES, 'UTF-8')));
        if ($frase === '') { continue; }
        $frase = mb_strimwidth($frase, 0, 240, '…', 'UTF-8');
    ?>
        <div class="frase">
            “<?= $e($frase) ?>”
            <?php if (!empty($dz['tema_nome'])): ?><small><?= $e($dz['tema_nome']) ?></small><?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?php $secoes['frases'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php
// só mostra a galeria se pelo menos uma foto tiver sido lida (uma galeria só com títulos não serve)
$fotos = array_values(array_filter($galeria ?? [], fn($f) => !empty($f['capaUri'])));
?>
<?php if (!empty($fotos)): ?>
    <div class="sec">Galeria</div>
    <table class="galeria galeria-4">
        <?php foreach (array_chunk($fotos, 4) as $linha): ?>
            <tr>
                <?php foreach ($linha as $ft): ?>
                    <td>
                        <div class="foto-quadro"><img style="<?= $cobrir($ft['capaUri'], 165, 105) ?>" src="<?= $ft['capaUri'] ?>" alt=""></div>
                        <?php if (!empty($ft['descricao'])): ?><div class="obra-titulo"><?= $e(mb_strimwidth($ft['descricao'], 0, 50, '…', 'UTF-8')) ?></div><?php endif; ?>
                        <div class="obra-info"><?= $e($ft['album'] ?? '') ?></div>
                    </td>
                <?php endforeach; ?>
                <?php for ($i = count($linha); $i < 4; $i++): ?><td></td><?php endfor; ?>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['galeria'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($premios)): ?>
    <div class="sec">Prémios e distinções</div>
    <table class="lista">
        <thead><tr><th>Ano</th><th>Prémio</th><th>Entidade</th></tr></thead>
        <?php foreach ($premios as $pr): ?>
            <tr>
                <td class="data"><?= $e(!empty($pr['ano']) ? $pr['ano'] : '—') ?></td>
                <td><strong><?= $e($pr['premiacao']) ?></strong></td>
                <td><?= $e($traco($pr['organicao'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['premios'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($atuacoes)): ?>
    <div class="sec">Atuações e eventos</div>
    <table class="lista">
        <thead><tr><th>Data</th><th>Evento</th><th>Local</th></tr></thead>
        <?php foreach ($atuacoes as $ev): ?>
            <tr>
                <td class="data"><?= $e($ev['data_evento']) ?></td>
                <td><strong><?= $e($ev['evento']) ?></strong></td>
                <td><?= $e($traco(implode(' · ', array_filter([$ev['local_evento'] ?? '', $ev['provincia'] ?? ''])))) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['atuacoes'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php if (!empty($imprensa)): ?>
    <div class="sec">Na imprensa</div>
    <table class="lista">
        <thead><tr><th>Data</th><th>Notícia</th><th>Fonte</th></tr></thead>
        <?php foreach ($imprensa as $nt):
            // ligação para a notícia no site (só se a notícia tiver os 3 campos que o Helper::noticiaUrl() lê)
            $linkNoticia = (class_exists('Helper') && !empty($nt['categoria_noticias']) && !empty($nt['tema']) && !empty($nt['id_noticias']))
                ? 'https://lea.co.ao' . Helper::noticiaUrl($nt)
                : '';
        ?>
            <tr>
                <td class="data"><?= $e(substr((string) ($nt['data_hora'] ?? ''), 0, 10)) ?></td>
                <td>
                    <strong><?= $e($nt['tema']) ?></strong>
                    <?php if ($linkNoticia !== ''): ?><div class="nota"><a href="<?= $e($linkNoticia) ?>">Ler notícia</a></div><?php endif; ?>
                </td>
                <td><?= $e($traco($nt['fontes'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php $secoes['imprensa'] = ob_get_clean(); ?>

<?php
// ── Ordem das secções ──
// Primeiro as da arte principal do artista; depois as restantes, pela ordem normal.
$ordemNormal = [
    'discografia', 'musicas', 'videoclipes', 'participacoes', 'audiovisual', 'videojogos',
    'artes_plasticas', 'ornamentos', 'literaria', 'poesia', 'frases', 'galeria',
    'premios', 'atuacoes', 'imprensa',
];
$prioridades = [
    'musica'          => ['discografia', 'musicas', 'videoclipes', 'participacoes'],
    'danca'           => ['atuacoes', 'galeria', 'audiovisual'],
    'pintura'         => ['artes_plasticas', 'ornamentos', 'galeria'],
    'escultura'       => ['ornamentos', 'artes_plasticas', 'galeria'],
    'teatro'          => ['atuacoes', 'audiovisual', 'galeria'],
    'literatura'      => ['literaria', 'poesia', 'frases'],
    'cinema'          => ['audiovisual', 'galeria'],
    'fotografia'      => ['galeria'],
    'banda desenhada' => ['literaria', 'galeria'],
    'video games'     => ['videojogos', 'audiovisual'],
    'arte digital'    => ['artes_plasticas', 'galeria', 'videojogos'],
];
$categoriaNorm = strtr(mb_strtolower(trim((string) ($artista['categoria'] ?? ''))), [
    'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e',
    'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c',
]);
foreach (array_unique(array_merge($prioridades[$categoriaNorm] ?? [], $ordemNormal)) as $chave) {
    echo $secoes[$chave] ?? '';
}
?>

<?php if (!empty($contactos)): ?>
    <div class="sec">Contactos e presença online</div>
    <table class="tab">
        <?php foreach ($contactos as $rotulo => $valor): ?>
            <tr><td class="k"><?= $e($rotulo) ?></td><td><?= $e($valor) ?></td></tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php if (!empty($qrUri)): ?>
    <!-- Código QR no fundo da última página (o espaço vazio reserva o lugar, para nunca ficar por cima do texto) -->
    <div style="height: 150px; page-break-inside: avoid;"></div>
    <div class="qr-fim">
        <table width="100%" cellspacing="0" cellpadding="0">
            <tr>
                <td valign="middle">
                    <div class="qr-titulo">Vê o perfil completo na LEA</div>
                    <div class="qr-texto">Aponta a câmara do telemóvel ao código ao lado e abre o perfil completo de <?= $e($artista['nomeA']) ?> na plataforma.</div>
                    <div class="qr-link"><?= $e(preg_replace('#^https?://#i', '', $urlPerfil)) ?></div>
                </td>
                <td width="125" align="right" valign="middle"><img src="<?= $qrUri ?>" style="width: 110px; height: 110px;" alt=""></td>
            </tr>
        </table>
    </div>
<?php endif; ?>
</body>
</html>