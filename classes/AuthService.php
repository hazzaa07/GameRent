<?php
require_once __DIR__.'/UserRepository.php';
require_once __DIR__.'/AccountSecurity.php';

final class AuthService
{
    private UserRepository $users;

    public function __construct(UserRepository $users)
    {
        $this->users = $users;
    }

    // Mengembalikan null bila login berhasil, atau pesan yang aman ditampilkan.
    public function login(string $email, string $password): ?string
    {
        if ($email === '' || $password === '') return 'Email dan password wajib diisi.';
        if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Format email tidak valid.';
        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) return 'Email atau password salah.';
        if ($user['status'] !== 'aktif' || !in_array($user['role'], ['admin','customer'], true)) {
            return 'Akun kamu sedang tidak aktif. Hubungi admin.';
        }
        $_SESSION = [];
        session_regenerate_id(true);
        foreach (['id','nama','email','no_telepon','role'] as $key) {
            $_SESSION[$key === 'id' ? 'user_id' : $key] = $user[$key];
        }
        $_SESSION['gr_auth_stamp'] = AccountSecurity::stamp($user);
        $_SESSION['last_activity'] = $_SESSION['gr_last_activity'] = time();
        return null;
    }
}
