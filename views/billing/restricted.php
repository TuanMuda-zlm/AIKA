<?php
$user = $currentUser;
component('role_protected', [
    'requiredRole' => 'Ust. Hanif — Bendahara Utama',
    'currentRoleLabel' => $user['name'] . ' (' . $user['sub_role_label'] . ')',
    'title' => 'Akses Modul Keuangan Syahriah Terkunci',
    'message' => 'Berdasarkan prinsip Strict Role-Partitioned Visibility (FR-06 & FR-07), data nominal tagihan dan tunggakan santri hanya dapat diakses secara eksklusif oleh Bendahara Pondok. Upaya akses ini telah dicatat pada Audit Trail keamanan.',
    'backUrl' => url('/dashboard'),
]);
