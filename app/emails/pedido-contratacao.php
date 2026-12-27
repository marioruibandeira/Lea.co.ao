<?php
/**
 * MODELO DE EMAIL: novo pedido de contratação
 *
 * $d = [
 *   'artista', 'nome', 'email', 'telefone', 'tipo_evento' (o nome, não o id),
 *   'data_evento' (AAAA-MM-DD ou ''), 'local_evento', 'orcamento', 'mensagem'
 * ]
 */

function emailPedidoContratacaoHtml(array $d): string
{
	$e = fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

	// WhatsApp: números angolanos de 9 dígitos recebem o indicativo 244
	$numero = preg_replace('/\D/', '', $d['telefone']);
	if (str_starts_with($numero, '00')) {
		$numero = substr($numero, 2);
	}
	if (strlen($numero) === 9 && $numero[0] === '9') {
		$numero = '244' . $numero;
	}

	$linha = function (string $rotulo, string $valor) use ($e): string {
		return '<tr>'
			. '<td style="padding:10px 0;border-bottom:1px solid #E5E7EB;color:#6B7280;font-size:13px;width:35%;vertical-align:top;">' . $e($rotulo) . '</td>'
			. '<td style="padding:10px 0;border-bottom:1px solid #E5E7EB;color:#111827;font-size:14px;font-weight:bold;vertical-align:top;word-break:break-word;">' . $e($valor) . '</td>'
			. '</tr>';
	};

	$detalhes = $linha('Tipo de evento', $d['tipo_evento'])
		. $linha('Data prevista', dataPedido($d['data_evento'] ?? ''))
		. $linha('Local', ($d['local_evento'] ?? '') ?: 'Não indicado')
		. $linha('Orçamento', orcamentoPedido($d['orcamento'] ?? ''));

	$contactos = $linha('Nome', $d['nome'])
		. $linha('Email', $d['email'])
		. $linha('Telefone', $d['telefone']);

	$mensagem = '';
	if (!empty($d['mensagem'])) {
		$mensagem = '<p style="margin:24px 0 8px;color:#6B7280;font-size:13px;">Mensagem do cliente</p>'
			. '<div style="background:#F3F4F6;border-left:4px solid #2563B0;border-radius:6px;padding:14px 16px;color:#111827;font-size:14px;line-height:1.6;word-break:break-word;">'
			. nl2br($e($d['mensagem'])) . '</div>';
	}

	$botao = fn(string $url, string $texto, string $cor): string =>
		'<a href="' . $e($url) . '" style="display:inline-block;background:' . $cor . ';color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:bold;padding:12px 22px;border-radius:99px;margin:0 6px 10px;">' . $e($texto) . '</a>';

	$botoes = $botao('mailto:' . $d['email'], 'Responder por email', '#2563B0')
		. ($numero !== '' ? $botao('https://wa.me/' . $numero, 'Abrir WhatsApp', '#128C4A') : '');

	$artista = $e($d['artista']);
	$tipo    = $e($d['tipo_evento']);

	return <<<HTML
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Novo pedido de contratação</title>
</head>
<body style="margin:0;padding:0;background:#F3F4F6;font-family:Arial,Helvetica,sans-serif;">
<div style="display:none;max-height:0;overflow:hidden;">{$tipo}: há um novo pedido para {$artista}.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F4F6;">
<tr><td align="center" style="padding:24px 12px;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border-radius:14px;overflow:hidden;">
    <tr><td style="background:#2563B0;background-image:linear-gradient(135deg,#2563B0,#534AB7);padding:28px 24px;text-align:center;color:#FFFFFF;">
      <div style="display:inline-block;background:#FFFFFF;border-radius:10px;padding:10px 16px;"><img src="cid:logo_lea" alt="LEA" width="120" style="display:block;width:120px;height:auto;border:0;color:#2563B0;font-size:22px;font-weight:bold;"></div>
      <h1 style="margin:14px 0 6px;font-size:20px;color:#FFFFFF;">Novo pedido de contratação</h1>
      <div style="font-size:14px;color:#FFFFFF;">{$artista} &middot; {$tipo}</div>
    </td></tr>
    <tr><td style="padding:28px 24px;">
      <p style="margin:0 0 20px;color:#111827;font-size:15px;line-height:1.6;">Olá! Recebeste um pedido para contratar <strong>{$artista}</strong>.</p>
      <h2 style="margin:0 0 4px;font-size:15px;color:#2563B0;">O evento</h2>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">{$detalhes}</table>
      {$mensagem}
      <h2 style="margin:28px 0 4px;font-size:15px;color:#2563B0;">O cliente</h2>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">{$contactos}</table>
      <div style="text-align:center;margin-top:26px;">{$botoes}</div>
    </td></tr>
    <tr><td style="background:#F9FAFB;padding:18px 24px;text-align:center;color:#6B7280;font-size:12px;line-height:1.6;">
      Recebeste este email porque representas {$artista} na LEA.<br>
      Usa estes dados apenas para responder a este pedido.
    </td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
HTML;
}

/** Versão só de texto (para o AltBody). */
function emailPedidoContratacaoTexto(array $d): string
{
	return "Novo pedido de contratação para {$d['artista']}\n\n"
		. "Tipo de evento: {$d['tipo_evento']}\n"
		. 'Data prevista: ' . dataPedido($d['data_evento'] ?? '') . "\n"
		. 'Local: ' . (($d['local_evento'] ?? '') ?: 'Não indicado') . "\n"
		. 'Orçamento: ' . orcamentoPedido($d['orcamento'] ?? '') . "\n\n"
		. "Cliente: {$d['nome']}\n"
		. "Email: {$d['email']}\n"
		. "Telefone: {$d['telefone']}\n\n"
		. 'Mensagem: ' . (($d['mensagem'] ?? '') ?: 'Sem mensagem') . "\n";
}

function dataPedido(string $data): string
{
	$t = $data !== '' ? strtotime($data) : false;
	return $t ? date('d/m/Y', $t) : 'A definir';
}

function orcamentoPedido($valor): string
{
	return is_numeric($valor) ? 'Kz ' . number_format((float) $valor, 0, ',', '.') : 'Não indicado';
}