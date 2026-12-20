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

$anoReg = (!empty($artista['anoreg']) && strtotime($artista['anoreg']))
    ? date('Y', strtotime($artista['anoreg']))
    : '—';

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

    body {
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 10px; line-height: 1.5; color: #1F2937;
    }

    /* Faixa do topo (ocupa a largura toda da página) */
    .banda {
        background: #2563B0; color: #FFFFFF;
        padding: 24px 36px;
        margin: -28px -36px 18px -36px;
    }
    .foto { width: 105px; border: 3px solid #FFFFFF; }
    .nome { font-size: 24px; font-weight: bold; color: #FFFFFF; margin: 0 0 4px 0; }
    .prof { font-size: 12px; color: #DBEAFE; margin: 0 0 4px 0; }
    .cat  { font-size: 9px;  color: #BFDBFE; }

    /* Números */
    .stats { width: 100%; border-collapse: collapse; }
    .stats td {
        width: 33%; text-align: center; padding: 10px 4px;
        border: 1px solid #E5E7EB; background: #F9FAFB;
    }
    .stats .num { font-size: 16px; font-weight: bold; color: #2563B0; }
    .stats .lbl { font-size: 8px; color: #6B7280; text-transform: uppercase; letter-spacing: 1px; }

    /* Títulos de secção */
    .sec {
        font-size: 11px; font-weight: bold; color: #2563B0;
        text-transform: uppercase; letter-spacing: 1px;
        border-bottom: 2px solid #F59E0B;
        padding-bottom: 3px; margin: 20px 0 10px 0;
    }

    p.bio { text-align: justify; line-height: 1.6; margin: 0 0 8px 0; }

    .tab { width: 100%; border-collapse: collapse; }
    .tab td { padding: 5px 0; border-bottom: 1px solid #F3F4F6; vertical-align: top; }
    .tab .k { width: 140px; color: #6B7280; font-weight: bold; }

    /* Listas em tabela (atuações e outras secções) */
    .lista { width: 100%; border-collapse: collapse; }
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
    .lista .nota { font-size: 8.5px; color: #6B7280; margin-top: 2px; line-height: 1.4; }

    /* Rodapé repetido em todas as páginas */
    .rodape {
        position: fixed; bottom: -42px; left: 0; right: 0;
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
                <td width="125" valign="middle"><img class="foto" src="<?= $fotoUri ?>" alt=""></td>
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
<?php endif; ?>

<?php if (!empty($dadosPessoais)): ?>
    <div class="sec">Dados pessoais</div>
    <table class="tab">
        <?php foreach ($dadosPessoais as $rotulo => $valor): ?>
            <tr><td class="k"><?= $e($rotulo) ?></td><td><?= $e($valor) ?></td></tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php if (!empty($albuns)):
    $temCapas = !empty(array_filter(array_column($albuns, 'capaUri')));
?>
    <div class="sec">Discografia</div>
    <table class="lista lista-capas">
        <tr>
            <?php if ($temCapas): ?><th></th><?php endif; ?>
            <th>Ano</th><th>Título</th><th>Formato</th><th>Género</th><th>Faixas</th>
        </tr>
        <?php foreach ($albuns as $al):
            $dataAlbum = $al['d_data'] ?? '';
            $anoAlbum  = ((int) ($al['d_ano'] ?? 0)) > 1900
                ? (int) $al['d_ano']
                : (($dataAlbum !== '' && $dataAlbum !== '0000-00-00' && strtotime($dataAlbum)) ? date('Y', strtotime($dataAlbum)) : '—');
        ?>
            <tr>
                <?php if ($temCapas): ?>
                    <td class="capa"><?php if (!empty($al['capaUri'])): ?><img src="<?= $al['capaUri'] ?>" alt=""><?php endif; ?></td>
                <?php endif; ?>
                <td class="data"><?= $e($anoAlbum) ?></td>
                <td><strong><?= $e($al['d_nome']) ?></strong></td>
                <td><?= $e($al['formato'] ?? '') ?></td>
                <td><?= $e($al['genero_nome'] ?? '') ?></td>
                <td><?= !empty($al['total_faixas']) ? (int) $al['total_faixas'] : '' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php if (!empty($livros)):
    $temCapasLivros = !empty(array_filter(array_column($livros, 'capaUri')));
?>
    <div class="sec">Obra literária</div>
    <table class="lista lista-capas">
        <tr>
            <?php if ($temCapasLivros): ?><th></th><?php endif; ?>
            <th>Ano</th><th>Título</th><th>Género</th><th>Páginas</th>
        </tr>
        <?php foreach ($livros as $lv):
            $anoLivro = ((int) ($lv['ano_pub_livro'] ?? 0)) > 1900 ? (int) $lv['ano_pub_livro'] : '—';
            $resumo   = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($lv['resumo'] ?? '')), ENT_QUOTES, 'UTF-8')));
            $resumo   = mb_strimwidth($resumo, 0, 170, '…', 'UTF-8');
        ?>
            <tr>
                <?php if ($temCapasLivros): ?>
                    <td class="capa"><?php if (!empty($lv['capaUri'])): ?><img src="<?= $lv['capaUri'] ?>" alt=""><?php endif; ?></td>
                <?php endif; ?>
                <td class="data"><?= $e($anoLivro) ?></td>
                <td>
                    <strong><?= $e($lv['titulo']) ?></strong>
                    <?php if ($resumo !== ''): ?><div class="nota"><?= $e($resumo) ?></div><?php endif; ?>
                </td>
                <td><?= $e($lv['genero_nome'] ?? '') ?></td>
                <td><?= !empty($lv['n_paginas']) ? (int) $lv['n_paginas'] : '' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php if (!empty($premios)): ?>
    <div class="sec">Prémios e distinções</div>
    <table class="lista">
        <tr><th>Ano</th><th>Prémio</th><th>Entidade</th></tr>
        <?php foreach ($premios as $pr): ?>
            <tr>
                <td class="data"><?= $e(!empty($pr['ano']) ? $pr['ano'] : '—') ?></td>
                <td><strong><?= $e($pr['premiacao']) ?></strong></td>
                <td><?= $e($pr['organicao'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php if (!empty($atuacoes)): ?>
    <div class="sec">Atuações e eventos</div>
    <table class="lista">
        <tr><th>Data</th><th>Evento</th><th>Local</th></tr>
        <?php foreach ($atuacoes as $ev): ?>
            <tr>
                <td class="data"><?= $e($ev['data_evento']) ?></td>
                <td><strong><?= $e($ev['evento']) ?></strong></td>
                <td><?= $e(implode(' · ', array_filter([$ev['local_evento'] ?? '', $ev['provincia'] ?? '']))) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php if (!empty($contactos)): ?>
    <div class="sec">Contactos e presença online</div>
    <table class="tab">
        <?php foreach ($contactos as $rotulo => $valor): ?>
            <tr><td class="k"><?= $e($rotulo) ?></td><td><?= $e($valor) ?></td></tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

</body>
</html>