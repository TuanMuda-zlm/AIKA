<?php
declare(strict_types=1);

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $user = Auth::user();
            redirect($user['role'] === 'santri' ? '/santri' : '/dashboard');
        }

        $demoAccounts = db()->query(
            'SELECT id, code_id, username, name, role, sub_role_label, kamar FROM users WHERE is_active = 1 ORDER BY FIELD(role, "lurah", "sekretaris", "bendahara", "santri"), id ASC'
        )->fetchAll();

        view('auth/login', [
            'pageTitle' => 'Gerbang Masuk & Simulasi Peran',
            'demoAccounts' => $demoAccounts,
        ]);
    }

    public function login(): void
    {
        Auth::verifyCsrf();
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            Auth::flash('Gagal Masuk', 'Username/NIP/NIS dan kata sandi wajib diisi.', 'error');
            redirect('/login');
        }

        $user = Auth::attempt($username, $password);
        if (!$user) {
            Auth::flash('Autentikasi Ditolak', 'Kredensial tidak cocok atau akun sedang dinonaktifkan.', 'error');
            redirect('/login');
        }

        Auth::flash('Assalamu\'alaikum, ' . $user['name'], 'Berhasil masuk sebagai ' . $user['sub_role_label'] . '.', 'success');
        redirect($user['role'] === 'santri' ? '/santri' : '/dashboard');
    }

    public function quickSwitchRole(): void
    {
        Auth::verifyCsrf();
        $targetRole = trim((string) ($_POST['target_role'] ?? ''));
        $allowed = ['lurah', 'sekretaris', 'bendahara', 'santri'];

        if (!in_array($targetRole, $allowed, true)) {
            Auth::flash('Peran Tidak Valid', 'Silakan pilih peran yang tersedia.', 'error');
            redirect('/login');
        }

        $stmt = db()->prepare('SELECT id, name, role, sub_role_label FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1');
        $stmt->execute([$targetRole]);
        $targetUser = $stmt->fetch();

        if (!$targetUser) {
            Auth::flash('Akun Uji Tidak Ditemukan', 'Belum ada akun aktif untuk peran ' . $targetRole, 'error');
            redirect('/login');
        }

        Auth::loginByUserId((int) $targetUser['id'], 'SIMULATION_ROLE_SWITCH');
        Auth::flash('Mode Simulasi Beralih', 'Peran aktif sekarang: ' . $targetUser['name'] . ' (' . $targetUser['sub_role_label'] . ').', 'info');
        redirect($targetUser['role'] === 'santri' ? '/santri' : '/dashboard');
    }

    public function quickSwitchUser(): void
    {
        Auth::verifyCsrf();
        $userId = (int) ($_POST['user_id'] ?? 0);
        if ($userId <= 0 || !Auth::loginByUserId($userId, 'SIMULATION_USER_SWITCH')) {
            Auth::flash('Gagal Beralih Akun', 'Akun simulasi tidak ditemukan atau nonaktif.', 'error');
            redirect('/login');
        }

        $user = Auth::user();
        Auth::flash('Akun Simulasi Aktif', $user['name'] . ' (' . $user['sub_role_label'] . ')', 'info');
        redirect($user['role'] === 'santri' ? '/santri' : '/dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        Auth::flash('Sesi Diakhiri', 'Anda telah keluar dari portal AIKA Al Barokah.', 'info');
        redirect('/login');
    }
}
