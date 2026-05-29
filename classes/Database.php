<?php
/**
 * Class Database
 * Mengelola koneksi ke MySQL menggunakan PDO (Singleton Pattern)
 */

require_once __DIR__ . '/../config/database.php';

class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }

    /** Mengambil instance tunggal (Singleton) */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /** Mendapatkan objek PDO */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    /** Menjalankan query SELECT, mengembalikan semua baris */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Menjalankan query SELECT, mengembalikan satu baris */
    public function fetchOne(string $sql, array $params = []): array|false
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /** Menjalankan query INSERT/UPDATE/DELETE */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->rowCount();
    }

    /** Mendapatkan ID terakhir yang diinsert */
    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    /** Memulai transaksi */
    public function beginTransaction(): void
    {
        $this->pdo->beginTransaction();
    }

    /** Commit transaksi */
    public function commit(): void
    {
        $this->pdo->commit();
    }

    /** Rollback transaksi */
    public function rollback(): void
    {
        $this->pdo->rollBack();
    }

    // Mencegah clone dan unserialize
    private function __clone() {}
    public function __wakeup() {}
}
