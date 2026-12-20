<?php
require_once __DIR__.'/Database.php';

final class AccountSecurity
{
    private Database $db;
    public function __construct(private mysqli $conn) { $this->db = new Database($conn); }

    public static function stamp(array $account): string {
        return hash('sha256', (string)$account['password'].'|'.(string)($account['generation'] ?? 0));
    }
    // Caller memegang lock baris users dalam transaksi.
    public function revoke(int $id): void {
        $this->db->statement("INSERT INTO gr_account_security(user_id,generation) VALUES(?,1)
            ON DUPLICATE KEY UPDATE generation=generation+1, reset_hash=NULL, reset_expires=NULL",'i',$id)->close();
    }
    // Kuota per 15 menit, tersimpan di database dan berlaku lintas sesi.
    public function rate(string $scope, string $value, int $limit): bool {
        $key = hash('sha256', $scope.'|'.$value);
        $bucket = intdiv(time(), 900);
        $this->conn->begin_transaction();
        try {
            $this->db->statement("INSERT INTO gr_recovery_limits(scope_key,bucket,hits) VALUES(?,?,1)
                ON DUPLICATE KEY UPDATE hits=IF(bucket=VALUES(bucket),LEAST(hits+1,1000000),1), bucket=VALUES(bucket)",'si',$key,$bucket)->close();
            $n = (int)$this->db->result("SELECT hits FROM gr_recovery_limits WHERE scope_key=?",'s',$key)->fetch_assoc()['hits'];
            $this->conn->commit();
            if (random_int(1,100)===1) $this->db->statement("DELETE FROM gr_recovery_limits WHERE bucket<?",'i',$bucket-96)->close();
            return $n <= $limit;
        } catch(Throwable $e) { $this->conn->rollback(); throw $e; }
    }
    private function digest(string $code, array $u): string {
        return hash('sha256', $code.'|'.$u['email'].'|'.self::stamp($u));
    }
    private function customer(string $email): ?array {
        $r = $this->db->result("SELECT u.id,u.nama,u.email,u.password,COALESCE(s.generation,0) generation,s.reset_hash,s.reset_expires
            FROM users u LEFT JOIN gr_account_security s ON s.user_id=u.id
            WHERE u.email=? AND u.role='customer' AND u.status='aktif' LIMIT 2 FOR UPDATE",'s',$email);
        return $r->num_rows===1 ? $r->fetch_assoc() : null;
    }
    public function issue(string $email): ?array {
        $this->conn->begin_transaction();
        try {
            $u=$this->customer($email);
            if (!$u) { $this->conn->commit(); return null; }
            $code=bin2hex(random_bytes(16));
            $hash=$this->digest($code,$u);
            $this->db->statement("INSERT INTO gr_account_security(user_id,reset_hash,reset_expires)
                VALUES(?,?,UTC_TIMESTAMP()+INTERVAL 15 MINUTE)
                ON DUPLICATE KEY UPDATE reset_hash=VALUES(reset_hash),reset_expires=VALUES(reset_expires)",'is',(int)$u['id'],$hash)->close();
            $this->conn->commit();
            return ['email'=>$u['email'],'nama'=>$u['nama'],'code'=>$code];
        } catch(Throwable $e) { $this->conn->rollback(); throw $e; }
    }
    public function reset(string $email,string $code,string $password): ?array {
        $this->conn->begin_transaction();
        try {
            $u=$this->customer($email);
            if (!$u || empty($u['reset_hash']) || empty($u['reset_expires'])
                || strtotime($u['reset_expires'].' UTC')<=time()
                || !hash_equals($u['reset_hash'],$this->digest($code,$u))) {
                $this->conn->rollback(); return null;
            }
            $this->db->statement("UPDATE users SET password=? WHERE id=?",'si',password_hash($password,PASSWORD_DEFAULT),(int)$u['id'])->close();
            $this->revoke((int)$u['id']);
            $this->conn->commit();
            return ['email'=>$u['email'],'nama'=>$u['nama']];
        } catch(Throwable $e) { $this->conn->rollback(); throw $e; }
    }
}
