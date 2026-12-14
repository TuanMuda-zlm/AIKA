<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/Helpers/Auth.php';
require_once __DIR__ . '/app/Helpers/View.php';
require_once __DIR__ . '/app/Services/GeminiClient.php';
require_once __DIR__ . '/app/Services/ChatbotService.php';
require_once __DIR__ . '/app/Services/CorpusSyncService.php';
require_once __DIR__ . '/app/Services/WaParserService.php';
require_once __DIR__ . '/app/Controllers/AuthController.php';
require_once __DIR__ . '/app/Controllers/SantriChatController.php';
require_once __DIR__ . '/app/Controllers/DashboardController.php';
require_once __DIR__ . '/app/Controllers/DocumentController.php';
require_once __DIR__ . '/app/Controllers/ScheduleController.php';
require_once __DIR__ . '/app/Controllers/BillingController.php';
require_once __DIR__ . '/app/Controllers/EscalationController.php';
require_once __DIR__ . '/app/Controllers/RbacController.php';

Auth::start();

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_url();
if ($base !== '' && str_starts_with($requestUri, $base)) {
    $route = substr($requestUri, strlen($base));
} else {
    $route = $requestUri;
}
$route = '/' . trim($route, '/');
if ($route === '') {
    $route = '/';
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// Route Dispatcher
switch ($route) {
    case '/':
        if (Auth::check()) {
            $u = Auth::user();
            redirect($u['role'] === 'santri' ? '/santri' : '/dashboard');
        }
        (new AuthController())->showLogin();
        break;

    case '/login':
        $ctrl = new AuthController();
        $method === 'POST' ? $ctrl->login() : $ctrl->showLogin();
        break;

    case '/logout':
        (new AuthController())->logout();
        break;

    case '/switch-role':
        if ($method === 'POST') {
            (new AuthController())->quickSwitchRole();
        }
        redirect('/login');
        break;

    case '/switch-user':
        if ($method === 'POST') {
            (new AuthController())->quickSwitchUser();
        }
        redirect('/login');
        break;

    // SCR-01: Santri Mobile Chatbot
    case '/santri':
        (new SantriChatController())->index();
        break;
    case '/santri/ask':
        if ($method === 'POST') (new SantriChatController())->ask();
        else redirect('/santri');
        break;
    case '/santri/feedback':
        if ($method === 'POST') (new SantriChatController())->feedback();
        else redirect('/santri');
        break;
    case '/santri/escalate':
        if ($method === 'POST') (new SantriChatController())->escalate();
        else redirect('/santri');
        break;
    case '/santri/reset-chat':
        if ($method === 'POST') (new SantriChatController())->resetChat();
        else redirect('/santri');
        break;
    case '/santri/confirm-billing':
        if ($method === 'POST') (new SantriChatController())->confirmBillingNote();
        else redirect('/santri');
        break;

    // SCR-02: Dashboard Overview
    case '/dashboard':
        (new DashboardController())->index();
        break;
    case '/dashboard/export-logs':
        (new DashboardController())->exportLogs();
        break;

    // SCR-03: Documents & Knowledge Base
    case '/documents':
        (new DocumentController())->index();
        break;
    case '/documents/store':
        if ($method === 'POST') (new DocumentController())->store();
        else redirect('/documents');
        break;
    case '/documents/approve':
        if ($method === 'POST') (new DocumentController())->approve();
        else redirect('/documents');
        break;
    case '/documents/archive':
        if ($method === 'POST') (new DocumentController())->archive();
        else redirect('/documents');
        break;
    case '/documents/sync':
        if ($method === 'POST') (new DocumentController())->syncCorpus();
        else redirect('/documents');
        break;
    case '/documents/download':
        (new DocumentController())->download();
        break;

    // SCR-04: Schedules & Piket
    case '/schedules':
        (new ScheduleController())->index();
        break;
    case '/schedules/store':
        if ($method === 'POST') (new ScheduleController())->store();
        else redirect('/schedules');
        break;
    case '/schedules/approve':
        if ($method === 'POST') (new ScheduleController())->approve();
        else redirect('/schedules');
        break;
    case '/schedules/sync':
        if ($method === 'POST') (new ScheduleController())->syncAll();
        else redirect('/schedules');
        break;

    // SCR-05: Syahriah & Billing (Bendahara Exclusive)
    case '/billing':
        (new BillingController())->index();
        break;
    case '/billing/store':
        if ($method === 'POST') (new BillingController())->store();
        else redirect('/billing');
        break;
    case '/billing/complete':
        if ($method === 'POST') (new BillingController())->updateIncomplete();
        else redirect('/billing');
        break;
    case '/billing/verify':
        if ($method === 'POST') (new BillingController())->verifyPaid();
        else redirect('/billing');
        break;
    case '/billing/simulate':
        if ($method === 'POST') (new BillingController())->simulate();
        else redirect('/billing');
        break;

    // SCR-06: Escalations
    case '/escalations':
        (new EscalationController())->index();
        break;
    case '/escalations/resolve':
        if ($method === 'POST') (new EscalationController())->resolve();
        else redirect('/escalations');
        break;

    // SCR-07: RBAC & Access Management (Lurah Exclusive)
    case '/rbac':
        (new RbacController())->index();
        break;
    case '/rbac/store-user':
        if ($method === 'POST') (new RbacController())->storeUser();
        else redirect('/rbac');
        break;
    case '/rbac/toggle-user':
        if ($method === 'POST') (new RbacController())->toggleUser();
        else redirect('/rbac');
        break;
    case '/rbac/update-role':
        if ($method === 'POST') (new RbacController())->updateRole();
        else redirect('/rbac');
        break;

    default:
        http_response_code(404);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>404 - Halaman Tidak Ditemukan</title></head><body style="font-family:sans-serif;text-align:center;padding:60px;background:#F8FAF9;color:#1E2925;">'
            . '<h1 style="color:#0F382C;">404 — Halaman Tidak Ditemukan</h1>'
            . '<p>Rute <code>' . e($route) . '</code> tidak tersedia pada sistem AIKA.</p>'
            . '<a href="' . url('/') . '" style="display:inline-block;margin-top:16px;padding:10px 20px;background:#1B5E43;color:#fff;border-radius:8px;text-decoration:none;">Kembali ke Beranda</a>'
            . '</body></html>';
        break;
}
