<?php
require_once __DIR__ . '/wp-load.php';

$to = 'kafmisio@gmail.com';
/*
$subject = 'Prueba de correo desde WordPress';
$message = 'Este es un correo de prueba enviado con wp_mail().';

$headers = [
    'Content-Type: text/html; charset=UTF-8',
    'From: Sitio WordPress <no-reply@civico.ar>'
];*/

$subject = 'Prueba mail() PHP';
$message = 'Correo enviado usando mail() directamente desde PHP.';
$headers = "From: no-reply@ciudadanos.ar\r\n";

if (mail($to, $subject, $message, $headers)) {
    echo 'mail() devolvió true.';
} else {
    echo 'mail() falló.';
}