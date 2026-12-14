<?php
declare(strict_types=1);

class BillingController
{
    public function index(): void
    {
        $user = Auth::requirePengurus();
        $pdo = db();

        // Strict Role-Partitioned Privacy: Only Bendahara!
        if ($user['role'] !== 'bendahara') {
            http_response_code(403);
            Auth::audit(
                (int) $user['id'],
                '403_BLOCKED',
                'route',
                '/billing',
                'critical',
                sprintf('Akun %s (%s) mencoba membuka /billing (Syahriah & Tagihan). Akses ditolak oleh gatekeeper RBAC.', $user['name'], $user['sub_role_label'])
            );
            view('billing/restricted', [
                'pageTitle' => 'Akses Terbatas — Syahriah & Tagihan',
                'activeNav' => 'billing',
                'breadcrumbs' => ['AIKA Portal', 'Syahriah & Tagihan', 'Akses Terkunci'],
                'currentUser' => $user,
            ], 'dashboard');
            return;
        }

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = $_GET['status'] ?? 'all';
        $kamar = $_GET['kamar'] ?? 'all';
        $previewId = (int) ($_GET['preview'] ?? 0);

        $where = ['1=1'];
        $params = [];

        if ($search !== '') {
            $where[] = '(u.name LIKE ? OR u.code_id LIKE ? OR u.kamar LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($status, ['Lunas', 'Belum Bayar', 'Menunggak', 'Data Tidak Lengkap'], true)) {
            $where[] = 'br.payment_status = ?';
            $params[] = $status;
        }
        if ($kamar !== 'all' && $kamar !== '') {
            $where[] = 'u.kamar LIKE ?';
            $params[] = '%' . $kamar . '%';
        }

        $sql = "
            SELECT br.*, u.name AS student_name, u.code_id AS student_nis, u.kamar,
                   rs.id AS reminder_id, rs.simulation_status, rs.sent_at AS reminder_sent_at,
                   uv.name AS verifier_name
            FROM billing_records br
            INNER JOIN users u ON br.student_user_id = u.id
            LEFT JOIN reminder_simulations rs ON rs.billing_id = br.id AND rs.period = br.period
            LEFT JOIN users uv ON br.verified_by = uv.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY FIELD(br.payment_status, 'Menunggak', 'Belum Bayar', 'Data Tidak Lengkap', 'Lunas'), br.id ASC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $records = $stmt->fetchAll();

        // KPI aggregates
        $totalCount = (int) $pdo->query('SELECT COUNT(*) FROM billing_records')->fetchColumn();
        $paidCount = (int) $pdo->query("SELECT COUNT(*) FROM billing_records WHERE payment_status = 'Lunas'")->fetchColumn();
        $unpaidCount = (int) $pdo->query("SELECT COUNT(*) FROM billing_records WHERE payment_status IN ('Belum Bayar', 'Menunggak')")->fetchColumn();
        $incompleteCount = (int) $pdo->query("SELECT COUNT(*) FROM billing_records WHERE payment_status = 'Data Tidak Lengkap'")->fetchColumn();
        $paidPct = $totalCount > 0 ? round(($paidCount / $totalCount) * 100, 1) : 0;

        // Selected preview record
        $previewRecord = null;
        foreach ($records as $r) {
            if ($previewId > 0 && (int) $r['id'] === $previewId) {
                $previewRecord = $r;
                break;
            }
            if ($previewRecord === null && in_array($r['payment_status'], ['Belum Bayar', 'Menunggak'], true)) {
                $previewRecord = $r;
            }
        }
        if ($previewRecord === null && !empty($records)) {
            $previewRecord = $records[0];
        }

        // Student list for creating new test billing record
        $students = $pdo->query("SELECT id, code_id, name, kamar FROM users WHERE role = 'santri' ORDER BY name ASC")->fetchAll();

        // Recent financial logs
        $logs = $pdo->query("
            SELECT al.*, u.name AS actor_name
            FROM audit_logs al
            LEFT JOIN users u ON al.actor_user_id = u.id
            WHERE al.object_type IN ('billing', 'reminder')
            ORDER BY al.id DESC
            LIMIT 5
        ")->fetchAll();

        view('billing/index', [
            'pageTitle' => 'Keuangan Syahriah & Pengingat',
            'activeNav' => 'billing',
            'breadcrumbs' => ['AIKA Portal', 'Bendahara', 'Syahriah & Tagihan'],
            'currentUser' => $user,
            'records' => $records,
            'stats' => [
                'total' => $totalCount,
                'paid' => $paidCount,
                'paid_pct' => $paidPct,
                'unpaid' => $unpaidCount,
                'incomplete' => $incompleteCount,
            ],
            'previewRecord' => $previewRecord,
            'students' => $students,
            'logs' => $logs,
            'search' => $search,
            'statusFilter' => $status,
            'kamarFilter' => $kamar,
        ], 'dashboard');
    }

    public function store(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if ($user['role'] !== 'bendahara') {
            http_response_code(403);
            die('Akses terbatas untuk Bendahara.');
        }

        $studentId = (int) ($_POST['student_user_id'] ?? 0);
        $billingType = trim((string) ($_POST['billing_type'] ?? 'Syahriah Bulanan'));
        $period = trim((string) ($_POST['period'] ?? 'Desember 2026'));
        $amountRaw = trim((string) ($_POST['amount'] ?? ''));
        $dueDate = trim((string) ($_POST['due_date'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        if ($studentId <= 0 || $period === '') {
            Auth::flash('Validasi Gagal', 'Santri dan periode tagihan wajib dipilih.', 'error');
            redirect('/billing');
        }

        $amount = ($amountRaw !== '' && is_numeric($amountRaw)) ? (float) $amountRaw : null;
        $due = $dueDate !== '' ? $dueDate : null;
        $status = ($amount === null || $due === null) ? 'Data Tidak Lengkap' : 'Belum Bayar';

        $stmt = db()->prepare("
            INSERT INTO billing_records (student_user_id, billing_type, period, amount, due_date, payment_status, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$studentId, $billingType, $period, $amount, $due, $status, $notes]);
        $newId = (int) db()->lastInsertId();

        Auth::audit((int) $user['id'], 'CREATE_BILLING', 'billing', (string) $newId, $status === 'Data Tidak Lengkap' ? 'warning' : 'info', $user['name'] . " menambahkan data uji tagihan #{$newId} ({$status}).");
        Auth::flash(
            $status === 'Data Tidak Lengkap' ? 'Data Ditandai Tidak Lengkap' : 'Tagihan Uji Ditambahkan',
            $status === 'Data Tidak Lengkap' ? 'Nominal atau jatuh tempo kosong; pengiriman pengingat diblokir otomatis (FR-06).' : "Tagihan {$billingType} periode {$period} berhasil disimpan."
        );
        redirect('/billing');
    }

    public function updateIncomplete(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if ($user['role'] !== 'bendahara') {
            http_response_code(403);
            die('Akses terbatas untuk Bendahara.');
        }

        $billingId = (int) ($_POST['billing_id'] ?? 0);
        $amountRaw = trim((string) ($_POST['amount'] ?? ''));
        $dueDate = trim((string) ($_POST['due_date'] ?? ''));

        if ($billingId <= 0 || !is_numeric($amountRaw) || (float) $amountRaw <= 0 || $dueDate === '') {
            Auth::flash('Data Masih Kurang', 'Nominal (> 0) dan tanggal jatuh tempo wajib diisi lengkap.', 'error');
            redirect('/billing');
        }

        db()->prepare("UPDATE billing_records SET amount = ?, due_date = ?, payment_status = 'Belum Bayar', notes = 'Data dilengkapi oleh Bendahara' WHERE id = ?")
            ->execute([(float) $amountRaw, $dueDate, $billingId]);

        Auth::audit((int) $user['id'], 'COMPLETE_BILLING', 'billing', (string) $billingId, 'info', $user['name'] . " melengkapi nominal dan jatuh tempo tagihan #{$billingId}.");
        Auth::flash('Data Tagihan Dilengkapi', 'Status berubah menjadi Belum Bayar dan siap untuk simulasi pengingat.');
        redirect('/billing?preview=' . $billingId);
    }

    public function verifyPaid(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if ($user['role'] !== 'bendahara') {
            http_response_code(403);
            die('Akses terbatas untuk Bendahara.');
        }

        $billingId = (int) ($_POST['billing_id'] ?? 0);
        $method = trim((string) ($_POST['payment_method'] ?? 'Tunai Kantor Bendahara'));

        $stmt = db()->prepare("SELECT br.*, u.name, u.code_id FROM billing_records br INNER JOIN users u ON br.student_user_id = u.id WHERE br.id = ?");
        $stmt->execute([$billingId]);
        $row = $stmt->fetch();
        if (!$row) {
            Auth::flash('Tagihan Tidak Ditemukan', '', 'error');
            redirect('/billing');
        }

        if ($row['amount'] === null || $row['due_date'] === null) {
            Auth::flash('Gagal Verifikasi', 'Lengkapi nominal dan jatuh tempo terlebih dahulu sebelum menandai lunas.', 'error');
            redirect('/billing');
        }

        db()->prepare("UPDATE billing_records SET payment_status = 'Lunas', payment_method = ?, verified_by = ?, verified_at = NOW() WHERE id = ?")
            ->execute([$method, (int) $user['id'], $billingId]);

        Auth::audit((int) $user['id'], 'VERIFY_PAYMENT', 'billing', (string) $billingId, 'success', $user['name'] . " memverifikasi pelunasan {$row['name']} (NIS {$row['code_id']}) via {$method}.");
        Auth::flash('Pembayaran Diverifikasi Lunas', "{$row['name']} (NIS {$row['code_id']}) telah ditandai Lunas.");
        redirect('/billing');
    }

    public function simulate(): void
    {
        Auth::verifyCsrf();
        $user = Auth::requirePengurus();
        if ($user['role'] !== 'bendahara') {
            http_response_code(403);
            die('Akses terbatas untuk Bendahara.');
        }

        $pdo = db();
        $ids = $_POST['billing_ids'] ?? [];
        if (!is_array($ids)) {
            $ids = [$ids];
        }
        $ids = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));

        if (empty($ids)) {
            Auth::flash('Tidak Ada Tagihan Dipilih', 'Centang minimal satu tagihan Belum Bayar atau Menunggak.', 'warning');
            redirect('/billing');
        }

        $createdCount = 0;
        $skippedDuplicate = 0;
        $skippedInvalid = 0;

        foreach ($ids as $bid) {
            $stmt = $pdo->prepare("SELECT br.*, u.name, u.code_id FROM billing_records br INNER JOIN users u ON br.student_user_id = u.id WHERE br.id = ?");
            $stmt->execute([$bid]);
            $bill = $stmt->fetch();
            if (!$bill) {
                continue;
            }
            if ($bill['payment_status'] === 'Lunas' || $bill['amount'] === null || $bill['due_date'] === null) {
                $skippedInvalid++;
                continue;
            }

            // Duplicate check
            $dup = $pdo->prepare('SELECT id FROM reminder_simulations WHERE billing_id = ? AND period = ? LIMIT 1');
            $dup->execute([$bid, $bill['period']]);
            if ($dup->fetch()) {
                $skippedDuplicate++;
                continue;
            }

            $customMsg = trim((string) ($_POST['custom_message'] ?? ''));
            $msg = $customMsg !== '' && count($ids) === 1
                ? $customMsg
                : sprintf(
                    'Assalamu\'alaikum Akhi/Ukhti %s. Tagihan %s (%s) sebesar %s jatuh tempo %s tercatat belum terkonfirmasi lunas. Pembayaran dapat diserahkan ke Kantor Bendahara (Ust. Hanif) atau rekening resmi BSI Pesantren Al Barokah.',
                    $bill['name'],
                    $bill['billing_type'],
                    $bill['period'],
                    rupiah($bill['amount']),
                    tgl_indo((string) $bill['due_date'])
                );

            $ins = $pdo->prepare("
                INSERT INTO reminder_simulations (billing_id, recipient_user_id, period, message_content, approval_status, simulation_status, approved_by, sent_at)
                VALUES (?, ?, ?, ?, 'approved', 'simulated_sent', ?, NOW())
            ");
            $ins->execute([$bid, (int) $bill['student_user_id'], $bill['period'], $msg, (int) $user['id']]);
            $createdCount++;

            Auth::audit((int) $user['id'], 'SIMULATE_REMINDER', 'reminder', (string) $bid, 'info', $user['name'] . " menyetujui simulasi pengingat untuk {$bill['name']} (NIS {$bill['code_id']}).");
        }

        if ($createdCount > 0) {
            $extra = $skippedDuplicate > 0 ? " ({$skippedDuplicate} dilewati karena sudah pernah dikirim untuk periode sama)" : '';
            Auth::flash('Simulasi Pengingat Disetujui', "{$createdCount} pengingat berhasil ditampilkan ke akun santri terkait (SCR-01){$extra}.");
        } elseif ($skippedDuplicate > 0) {
            Auth::flash('Pencegahan Duplikasi Aktif', 'Pengingat untuk santri & periode tersebut sudah pernah disimulasikan sebelumnya.', 'warning');
        } else {
            Auth::flash('Simulasi Dibatalkan', 'Pastikan tagihan berstatus Belum Bayar/Menunggak dan datanya lengkap.', 'error');
        }
        redirect('/billing');
    }
}
