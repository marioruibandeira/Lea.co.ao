<?php
// Só pode ser executado no terminal
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require __DIR__ . '/vendor/autoload.php';
$config = require __DIR__ . '/config/mail.php';

use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer(true);

try {
	$mail->isSMTP();
	$mail->Host       = $config['host'];
	$mail->Port       = $config['port'];
	$mail->SMTPAuth   = true;
	$mail->Username   = $config['username'];
	$mail->Password   = $config['password'];
	$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
	$mail->CharSet    = 'UTF-8';

	$mail->setFrom($config['from_email'], $config['from_name']);
	$mail->addAddress('liplight@gmail.com');
	$mail->Subject = 'Teste de envio da LEA';
	$mail->Body    = 'Se estás a ler isto, o envio por SMTP está a funcionar. Acentuação: ção, é, ã.';

	$mail->send();
	echo "Enviado com sucesso.\n";
} catch (\Exception $e) {
	echo "Falhou: {$mail->ErrorInfo}\n";
}