<?php
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once __DIR__ . '/pedido-contratacao.php';

use PHPMailer\PHPMailer\PHPMailer;

/** Envia o pedido ao representante. Lança uma excepção se falhar. */
function enviarEmailContratacao(string $destino, array $dados): void
{
	$raiz   = dirname(__DIR__, 2);
	$config = require $raiz . '/config/mail.php';

	$mail = new PHPMailer(true);
	$mail->isSMTP();
	$mail->Host       = $config['host'];
	$mail->Port       = $config['port'];
	$mail->SMTPAuth   = true;
	$mail->Username   = $config['username'];
	$mail->Password   = $config['password'];
	$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
	$mail->CharSet    = 'UTF-8';
	$mail->Timeout    = 10; // não deixa o cliente à espera se o servidor não responder

	$mail->setFrom($config['from_email'], $config['from_name']);
	$mail->addAddress($destino);
	$mail->addReplyTo($dados['email'], $dados['nome']);

	$logo = $raiz . '/images/logo.png';
	if (is_file($logo)) {
		$mail->addEmbeddedImage($logo, 'logo_lea');
	}

	$mail->isHTML(true);
	$mail->Subject = 'Novo pedido de contratação para ' . $dados['artista'];
	$mail->Body    = emailPedidoContratacaoHtml($dados);
	$mail->AltBody = emailPedidoContratacaoTexto($dados);

	$mail->send();
}