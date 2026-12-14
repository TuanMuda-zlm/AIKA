<?php
declare(strict_types=1);

class RbacController
{
    public function index(): void
    {
        $user = Auth::requirePengurus();
        $pdo = db();

        if ($user['role'] !== 'lurah') {
            http_response_code(403);
            Auth::audit(
                (int) $user['id'],
                '403_BLOCKED',
                'route',
                '/rbac',
                'critical',
                sprintf('Akun %s (%s) mencoba membuka /rbac (Manajemen Peran). Diblokir oleh Otorisator Lurah.', $user['name'], $user['sub_role_label'])
            );
            view('rbac/restricted', [
                'pageTitle' => 'Akses Terbatas — Hak Akses & Peran',
                'activeNav' => 'rbac',
                'breadcrumbs' => ['AIKA Portal', 'Hak Akses', 'Akses Terkunci'],
                'currentUser' => $user,
            ], 'dashboard');
            return;
        }

        $search = trim((string) ($_GET['q'] ?? ''));
        $roleFilter = $_GET['role'] ?? 'all';

        $where = ['1=1'];
        $params = [];
        if ($search !== '') {
            $where[] = '(name LIKE ? OR code_id LIKE ? OR username LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($roleFilter, ['lurah', 'sekretaris', 'bendahara', 'santri'], true)) {
            $where[] = 'role = ?';
            $params[] = $roleFilter;
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(role, "lurah", "sekretaris", "bendahara", "santri"), id ASC');
        $stmt->execute($params);
        $usersList = $stmt->fetchAll();

        // RBAC Matrix
        $permRows = $pdo->query('SELECT * FROM role_permissions ORDER BY id ASC')->fetchAll();
        $matrix = [];
        foreach ($permRows as $pr) {
            $matrix[$pr['module_key']]['label'] = $pr['module_label'];
            $matrix[$pr['module_key']]['roles'][$pr['role']] = $pr;
        }

        // Counts
        $pengurusCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'santri' AND is_active = 1")->fetchColumn();
        $santriCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'santri' AND is_active = 1")->fetchColumn();
        $blockedCount = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action = '403_BLOCKED'")->fetchColumn();

        // Recent security audit logs
        $auditLogs = $pdo->query("
            SELECT al.*, u.name AS actor_name
            FROM audit_logs al
            LEFT JOIN users u ON al.actor_user_id = u.id
            ORDER BY al.id DESC
            LIMIT 8
        ")->fetchAll();

        // Impersonation targets
        $impersonateTargets = $pdo->query("SELECT id, name, code_id, role, sub_role_label FROM users WHERE id IN (1, 2, 3, 6) ORDER BY id ASC")->fetchAll();

        view('rbac/index', [
            'pageTitle' => 'Hak Akses & Manajemen Peran Pengurus',
            'activeNav' => 'rbac',
            'breadcrumbs' => ['AIKA Portal', 'Pengaturan & Keamanan', 'Hak Akses & Peran'],
            'currentUser' => $user,
            'usersList' => $usersList,
            'matrix' => $matrix,
            'counts' => [
                'pengurus' => $pengurusCount,
                'santri' => $santriCount,
                'blocked' => $blockedCount,
            ],
            'auditLogs' => $auditLogs,
            'impersonateTargets' => $impersonateTargets,
            'search' => $search,
            'roleFilter' => $roleFilter,
        ], 'dashboard');
    }

    public function storeUser(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if ($user['role'] !== 'lurah') {
            http_response_code(403);
            die('Hanya Lurah Pondok yang dapat menambah akun.');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $codeId = strtoupper(trim((string) ($_POST['code_id'] ?? '')));
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $role = $_POST['role'] ?? 'sekretaris';
        $subRole = trim((string) ($_POST['sub_role_label'] ?? ''));
        $kamar = trim((string) ($_POST['kamar'] ?? ''));

        if ($name === '' || $codeId === '' || $username === '') {
            Auth::flash('Validasi Gagal', 'Nama, NIP/NIS, dan username wajib diisi.', 'error');
            redirect('/rbac');
        }
        if (!in_array($role, ['lurah', 'sekretaris', 'bendahara', 'santri'], true)) {
            $role = 'sekretaris';
        }

        $privacy = match ($role) {
            'bendahara' => 'full',
            'lurah' => 'aggregate',
            'sekretaris' => 'denied',
            default => 'self_only',
        };
        $scopes = match ($role) {
            'bendahara' => 'Syahriah Penuh,Validasi Bayar',
            'lurah' => 'Overview,SOP Review,Disposisi,RBAC',
            'sekretaris' => 'Dokumen & SOP,Jadwal Piket',
            default => 'Chatbot AIKA,Tagihan Diri',
        };
        if ($subRole === '') {
            $subRole = ucfirst($role) . ' Pondok';
        }

        try {
            $stmt = db()->prepare("
                INSERT INTO users (code_id, username, name, password_hash, role, sub_role_label, kamar, module_scopes, financial_privacy, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([
                $codeId,
                $username,
                $name,
                password_hash('aika2026', PASSWORD_BCRYPT),
                $role,
                $subRole,
                $kamar !== '' ? $kamar : null,
                $scopes,
                $privacy,
            ]);
            Auth::audit((int) $user['id'], 'CREATE_USER', 'user', $codeId, 'success', $user['name'] . " menambahkan akun uji {$name} ({$codeId}) sebagai {$role}.");
            Auth::flash('Akun Uji Ditambahkan', "{$name} ({$codeId}) berhasil dibuat dengan kata sandi default aika2026.");
        } catch (PDOException $e) {
            Auth::flash('Gagal Menyimpan Akun', 'NIP/NIS atau username sudah terdaftar.', 'error');
        }
        redirect('/rbac');
    }

    public function toggleUser(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if ($user['role'] !== 'lurah') {
            http_response_code(403);
            die('Akses terlarang.');
        }

        $targetId = (int) ($_POST['target_user_id'] ?? 0);
        if ($targetId === (int) $user['id']) {
            Auth::flash('Tidak Diizinkan', 'Anda tidak dapat menonaktifkan akun Lurah yang sedang aktif.', 'warning');
            redirect('/rbac');
        }

        $stmt = db()->prepare('SELECT id, name, is_active FROM users WHERE id = ?');
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();
        if ($target) {
            $nextState = $target['is_active'] ? 0 : 1;
            db()->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$nextState, $targetId]);
            Auth::audit((int) $user['id'], 'TOGGLE_USER_STATUS', 'user', (string) $targetId, 'warning', $user['name'] . ' mengubah status aktif ' . $target['name'] . ' menjadi ' . ($nextState ? 'Aktif' : 'Nonaktif') . '.');
            Auth::flash('Status Akun Diperbarui', $target['name'] . ' sekarang berstatus ' . ($nextState ? 'Aktif' : 'Nonaktif') . '.');
        }
        redirect('/rbac');
    }

    public function updateRole(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if ($user['role'] !== 'lurah') {
            http_response_code(403);
            die('Akses terlarang.');
        }

        $targetId = (int) ($_POST['target_user_id'] ?? 0);
        $newRole = $_POST['new_role'] ?? 'sekretaris';
        if (!in_array($newRole, ['lurah', 'sekretaris', 'bendahara', 'santri'], true)) {
            redirect('/rbac');
        }

        $privacy = match ($newRole) {
            'bendahara' => 'full',
            'lurah' => 'aggregate',
            'sekretaris' => 'denied',
            default => 'self_only',
        };

        db()->prepare('UPDATE users SET role = ?, financial_privacy = ? WHERE id = ?')->execute([$newRole, $privacy, $targetId]);
        Auth::audit((int) $user['id'], 'UPDATE_USER_ROLE', 'user', (string) $targetId, 'info', $user['name'] . " memperbarui peran pengguna #{$targetId} menjadi {$newRole}.");
        Auth::flash('Peran Diperbarui', 'Kewenangan dan partisi finansial disesuaikan otomatis.');
        redirect('/rbac');
    }
}
