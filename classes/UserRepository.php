<?php
require_once __DIR__.'/Database.php';

final class UserRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function findByEmail(string $email): ?array
    {
        $result = $this->db->result(
            'SELECT u.id, u.nama, u.email, u.no_telepon, u.password, u.role, u.status, COALESCE(s.generation,0) generation FROM users u LEFT JOIN gr_account_security s ON s.user_id=u.id WHERE u.email = ? LIMIT 2',
            's', $email
        );
        return $result->num_rows === 1 ? $result->fetch_assoc() : null;
    }
}
