<?php
session_start();
require_once __DIR__ . '/../config/config.php';

function current_user() {
    $u = $_SESSION['user'] ?? null;
    if (!$u) return null;
    if (!in_array($u['role'] ?? null, ['admin', 'guru', 'kepala_sekolah'], true)) {
        unset($_SESSION['user']);
        return null;
    }
    return $u;
}
function require_login(): void { if (!current_user()) redirect('/login.php'); }
function require_role(array $roles): void {
    require_login();
    $u = current_user();
    if (!in_array($u['role'], $roles, true)) { http_response_code(403); exit('Akses ditolak'); }
}
function role_home(string $role): string {
    return match ($role) {
        'admin' => '/admin/index.php',
        'guru' => '/guru/index.php',
        'kepala_sekolah' => '/kepsek/index.php',
        default => '/logout.php',
    };
}
function school_settings(): array {
    return [
        'sekolah' => db()->query('SELECT * FROM sekolah WHERE id=1')->fetch(),
        'jadwal' => db()->query('SELECT * FROM jadwal WHERE id=1')->fetch(),
    ];
}
function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float {
    $R = 6371000; $dLat = deg2rad($lat2 - $lat1); $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2)**2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2)**2;
    return 2 * $R * atan2(sqrt($a), sqrt(1-$a));
}
function today_date(): string { return date('Y-m-d'); }
function now_time(): string { return date('H:i:s'); }
