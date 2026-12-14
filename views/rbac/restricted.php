<?php
$user = $currentUser;
component('role_protected', [
    'requiredRole' => 'Ust. Mansur — Lurah Pondok Utama',
    'currentRoleLabel' => $user['name'] . ' (' . $user['sub_role_label'] . ')',
    'title' => 'Pengaturan Hak Akses & RBAC Khusus Lurah',
    'message' => 'Berdasarkan ketentuan tata kelola pondok (FR-01), pengelolaan akun pengurus dan matriks partisi kewenangan hanya dapat dibuka oleh Lurah Pondok.',
    'backUrl' => url('/dashboard'),
]);
