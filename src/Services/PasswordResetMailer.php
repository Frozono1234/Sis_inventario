<?php

declare(strict_types=1);

namespace SisInventario\Services;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class PasswordResetMailer
{
    public function enviarEnlace(string $correo, string $nombre, string $url): void
    {
        /** @var array{
         *     host: string, port: int, username: string, password: string,
         *     encryption: string, from_email: string, from_name: string,
         *     app_base_url: string
         * } $configuracion
         */
        $configuracion = require dirname(__DIR__, 2) . '/config/mail.php';
        $encriptacion = $configuracion['encryption'];
        if ($configuracion['host'] === ''
            || $configuracion['username'] === ''
            || $configuracion['password'] === ''
            || filter_var($configuracion['from_email'], FILTER_VALIDATE_EMAIL) === false
            || $configuracion['port'] < 1
            || !in_array($encriptacion, ['tls', 'ssl'], true)) {
            throw new RuntimeException('La configuración SMTP está incompleta o no es válida.');
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $configuracion['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $configuracion['username'];
            $mail->Password = $configuracion['password'];
            $mail->Port = $configuracion['port'];
            $mail->Timeout = 10;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->SMTPSecure = $encriptacion === 'ssl'
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->setFrom($configuracion['from_email'], $configuracion['from_name']);
            $mail->addAddress($correo, $nombre);
            $mail->isHTML(true);
            $mail->Subject = 'Restablecer contraseña';
            $safeName = htmlspecialchars($nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $mail->Body = '<p>Hola ' . $safeName . ':</p>'
                . '<p>Recibimos una solicitud para restablecer la contraseña de tu cuenta.</p>'
                . '<p><a href="' . $safeUrl . '">Cambiar contraseña</a></p>'
                . '<p>Este enlace vence en 30 minutos y solo puede utilizarse una vez.</p>'
                . '<p>Si no solicitaste este cambio, puedes ignorar este mensaje.</p>';
            $mail->AltBody = "Hola {$nombre}:\n\n"
                . "Para restablecer tu contraseña, visita este enlace:\n{$url}\n\n"
                . "El enlace vence en 30 minutos y solo puede utilizarse una vez. "
                . 'Si no solicitaste este cambio, puedes ignorar este mensaje.';
            $mail->send();
        } catch (MailException $exception) {
            $diagnostico = $mail->ErrorInfo !== ''
                ? $mail->ErrorInfo
                : $exception->getMessage();
            $diagnostico = preg_replace('/[\r\n\t]+/', ' ', $diagnostico) ?? 'Error SMTP';
            foreach ([$configuracion['username'], $configuracion['password'], $correo] as $datoPrivado) {
                if ($datoPrivado !== '') {
                    $diagnostico = str_replace($datoPrivado, '[redactado]', $diagnostico);
                }
            }
            error_log('PHPMailer no pudo enviar el mensaje: ' . $diagnostico);
            throw new RuntimeException('No se pudo enviar el correo de recuperación.');
        }
    }
}
