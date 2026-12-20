<?php
final class Database
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public static function connect(array $config): mysqli
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = new mysqli($config['host'], $config['username'], $config['password'], $config['database']);
        $conn->set_charset('utf8mb4');
        return $conn;
    }

    public function statement(string $sql, string $types = '', ...$args): mysqli_stmt
    {
        if (strlen($types) !== count($args) || !preg_match('/^[idsb]*$/D', $types)) {
            throw new InvalidArgumentException('Parameter database tidak valid.');
        }
        $stmt = $this->connection->prepare($sql);
        if ($stmt === false) throw new RuntimeException('Persiapan query gagal.');
        try {
            if ($stmt->param_count !== count($args)) throw new InvalidArgumentException('Jumlah parameter tidak sesuai.');
            if ($types !== '' && !$stmt->bind_param($types, ...$args)) throw new RuntimeException('Binding parameter gagal.');
            if (!$stmt->execute()) throw new RuntimeException('Eksekusi query gagal.');
            return $stmt;
        } catch (Throwable $e) {
            $stmt->close();
            throw $e;
        }
    }

    public function result(string $sql, string $types = '', ...$args): mysqli_result
    {
        $stmt = $this->statement($sql, $types, ...$args);
        try {
            $result = $stmt->get_result();
            if ($result === false) throw new RuntimeException('Hasil query tidak tersedia.');
            return $result;
        } finally {
            $stmt->close();
        }
    }
}
