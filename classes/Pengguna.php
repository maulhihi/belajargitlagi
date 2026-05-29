<?php
/**
 * Class Pengguna
 * Model untuk mengelola otentikasi login admin dan petugas
 */

require_once __DIR__ . '/BaseModel.php';

class Pengguna extends BaseModel
{
    protected string $table = 'pengguna';

    /**
     * Memproses otentikasi masuk pengguna
     * 
     * @param string $username
     * @param string $password
     * @return array|false Record pengguna jika sukses, false jika gagal
     */
    public function login(string $username, string $password): array|false
    {
        $sql = "SELECT * FROM {$this->table} WHERE username = ?";
        $user = $this->db->fetchOne($sql, [$username]);

        if ($user && password_verify($password, $user['password'])) {
            // Hapus password dari array demi keamanan sebelum dikembalikan
            unset($user['password']);
            return $user;
        }

        return false;
    }
}
