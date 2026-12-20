<?php
// Token terpisah untuk setiap jenis formulir.
final class FormToken
{
    public static function create(string $form): string
    {
        return $_SESSION['gr_tokens'][$form] ??= bin2hex(random_bytes(32));
    }

    public static function verify(string $form): void
    {
        $sent = $_POST['csrf'] ?? null;
        if (!is_string($sent) || !hash_equals(self::create($form), $sent)) {
            http_response_code(403);
            exit('Form sudah tidak berlaku. Buka ulang halaman lalu coba lagi.');
        }
    }

    public static function renew(string $form): void
    {
        unset($_SESSION['gr_tokens'][$form]);
    }
}
