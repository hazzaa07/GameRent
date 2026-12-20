<?php
require_once __DIR__.'/classes/Database.php';
// Adapter kompatibilitas untuk modul lama. Query dieksekusi oleh class Database.
function gr_db_stmt(mysqli $conn, string $sql, string $types = '', ...$args): mysqli_stmt
{
    return (new Database($conn))->statement($sql, $types, ...$args);
}
function gr_db_result(mysqli $conn, string $sql, string $types = '', ...$args): mysqli_result
{
    return (new Database($conn))->result($sql, $types, ...$args);
}
