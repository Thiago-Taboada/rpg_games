<?php
declare(strict_types=1);
/**
 * Genera un token HMAC simple username|exp → base64.payload + firma truncada.
 * @param string $username
 * @param int $segundos Validez (default 1h)
 */
function gerarToken(string $username, int $segundos = 3600): string {
    $expiration = time() + $segundos;
    $payload = $username . '|' . $expiration;
    $payloadEncoded = base64_encode($payload);
    $firma = substr(hash_hmac('sha256', $payload, AUTH_SECRET), 0, 20);
    return $payloadEncoded . '.' . $firma;
}

/** Valida token y retorna username o false */
function validarToken(string $token) {
    if (!str_contains($token, '.')) return false;

    [$payloadEncoded, $firmaRecibida] = explode('.', $token, 2);
    $payload = base64_decode($payloadEncoded, true);
    if (!$payload || !str_contains($payload, '|')) return false;

    [$username, $expiration] = explode('|', $payload, 2);
    if (time() > (int)$expiration) return false;

    $firmaEsperada = substr(hash_hmac('sha256', $payload, AUTH_SECRET), 0, 20);
    return hash_equals($firmaEsperada, $firmaRecibida) ? $username : false;
}
