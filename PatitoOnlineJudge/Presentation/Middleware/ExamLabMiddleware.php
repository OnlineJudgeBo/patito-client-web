<?php

namespace PatitoOnlineJudge\Presentation\Middleware;

use PatitoOnlineJudge\Config\DatabaseConnector;

// While a contest marked as real exam (contest.is_exam) is running, every page of that contest (any
// request with cid) is guarded:
// - with lab IPs (exam_lab_ips), only those IPs get in;
// - each student is tied to the first browser they opened the exam in (exam_session); another browser
//   gets a red notice until staff release the student from the exam monitor.
// Each refused attempt is counted in exam_event for the monitor. Staff are never blocked. The tables
// are created by the admin API on startup; while they are missing only the lab check applies.
class ExamLabMiddleware
{
    private const DEVICE_COOKIE = 'exam_device';

    private $db;

    public function handle()
    {
        $cid = (int) ($_GET['cid'] ?? $_POST['cid'] ?? 0);
        if ($cid <= 0 || $this->isStaff()) {
            return;
        }

        try {
            $this->db = (new DatabaseConnector())->getConnection();
            $statement = $this->db->prepare(
                "SELECT exam_lab_ips FROM contest
                 WHERE contest_id = :cid AND is_exam = 1 AND :now BETWEEN start_time AND end_time"
            );
            $statement->execute([':cid' => $cid, ':now' => date('Y-m-d H:i:s')]);
            $labIps = $statement->fetchColumn();
        } catch (\Throwable $e) {
            return; // columns missing or database down: the contest pages report their own errors
        }
        if ($labIps === false) {
            return; // not an exam, or not running
        }

        $userId = (string) ($_SESSION['user_id'] ?? '');
        $siteId = (int) ($_SERVER['SITE_ID'] ?? 0);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $allowed = self::split((string) $labIps);
        // A Docker address means nginx did not get the real client IP (see nginx.conf set_real_ip_from):
        // blocking it would lock out the whole lab, so it is let through like the API's monitor ignores it.
        $unknownIp = BlockRulesMiddleware::ipMatches($ip, '172.16.0.0/12');
        $device = self::device();

        if ($allowed && !$unknownIp && !self::allows($allowed, $ip)) {
            $this->countAttempt($cid, $siteId, $userId, $ip, $device, 'outside_lab');
            $this->refuse(
                'No puedes ingresar desde esta computadora. El examen solo se puede dar desde: ' . implode(', ', $allowed),
                $ip
            );
        }

        if ($userId === '') {
            return;
        }

        try {
            $this->db->prepare(
                "INSERT IGNORE INTO exam_session (contest_id, site_id, user_id, device, ip, started_at, last_seen)
                 VALUES (:cid, :site, :user, :device, :ip, NOW(), NOW())"
            )->execute([':cid' => $cid, ':site' => $siteId, ':user' => $userId, ':device' => $device, ':ip' => $ip]);
            $statement = $this->db->prepare(
                "SELECT device, ip, started_at FROM exam_session WHERE contest_id = :cid AND site_id = :site AND user_id = :user"
            );
            $statement->execute([':cid' => $cid, ':site' => $siteId, ':user' => $userId]);
            $session = $statement->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return; // exam_session not created yet
        }

        if (!$session || hash_equals((string) $session['device'], $device)) {
            $this->db->prepare(
                "UPDATE exam_session SET ip = :ip, last_seen = NOW() WHERE contest_id = :cid AND site_id = :site AND user_id = :user"
            )->execute([':cid' => $cid, ':site' => $siteId, ':user' => $userId, ':ip' => $ip]);
            return;
        }

        $this->countAttempt($cid, $siteId, $userId, $ip, $device, 'other_session');
        $this->refuse(
            // A lab shares one public IP, so the same IP here is normal: the browser is what differs.
            'Este examen ya se abrió con tu cuenta en otra computadora o navegador (desde las '
                . date('H:i', strtotime($session['started_at'])) . ', IP ' . $session['ip'] . '). '
                . 'Solo se permite un navegador por estudiante: otro navegador, una ventana de incógnito o borrar las cookies cuentan como otra computadora.',
            $ip
        );
    }

    public static function split(string $labIps): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,\n]/', $labIps))));
    }

    public static function allows(array $allowed, string $ip): bool
    {
        foreach ($allowed as $rule) {
            if (BlockRulesMiddleware::ipMatches($ip, $rule)) {
                return true;
            }
        }
        return false;
    }

    // One random id per browser, kept across logout/login so the same computer is never locked out.
    public static function device(): string
    {
        $device = $_COOKIE[self::DEVICE_COOKIE] ?? '';
        if (!preg_match('/^[a-f0-9]{32}$/', $device)) {
            $device = bin2hex(random_bytes(16));
            setcookie(self::DEVICE_COOKIE, $device, [
                'expires' => time() + 7 * 86400,
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE[self::DEVICE_COOKIE] = $device;
        }
        return $device;
    }

    // The device is kept so staff can log that browser out from the monitor (SessionKickMiddleware).
    private function countAttempt(int $cid, int $siteId, string $userId, string $ip, string $device, string $reason)
    {
        try {
            $this->db->prepare(
                "INSERT INTO exam_event (contest_id, site_id, user_id, ip, reason, device, attempts, first_at, last_at)
                 VALUES (:cid, :site, :user, :ip, :reason, :device, 1, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_at = NOW(), device = VALUES(device)"
            )->execute([':cid' => $cid, ':site' => $siteId, ':user' => $userId, ':ip' => $ip, ':reason' => $reason, ':device' => $device]);
        } catch (\Throwable $e) {
            // exam_event not created yet: the student is still refused
        }
    }

    private function isStaff(): bool
    {
        foreach (['Administrador', 'Docente', 'Auxiliar'] as $role) {
            if (($_SESSION[$role] ?? '') === $role) {
                return true;
            }
        }
        return false;
    }

    private function refuse(string $reason, string $ip)
    {
        http_response_code(403);
        $e = fn($text) => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Concurso en modo examen</title>
<style>
  body { margin: 0; font-family: system-ui, sans-serif; background: #f6f6f6; color: #222; }
  .box { max-width: 640px; margin: 10vh auto; padding: 0 16px; }
  .alert { background: #b91c1c; color: #fff; padding: 24px; border-radius: 6px; }
  .alert h1 { margin: 0 0 12px; font-size: 1.6rem; }
  .alert p { margin: 8px 0; font-size: 1.05rem; line-height: 1.5; }
  code { background: rgba(255, 255, 255, .18); padding: 2px 6px; border-radius: 3px; }
  a { color: #b91c1c; }
</style>
</head>
<body>
<div class="box">
  <div class="alert">
    <h1>Este concurso está en modo examen</h1>
    <p>{$e($reason)}</p>
    <p>Tu IP: <code>{$e($ip)}</code></p>
    <p>Si es un error, contacta con el administrador o docente del examen.</p>
  </div>
  <p><a href="contest.php">Volver a concursos</a> · <a href="logout.php">Cerrar sesión</a></p>
</div>
</body>
</html>
HTML;
        exit;
    }
}

// Self-check: php ExamLabMiddleware.php
if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once __DIR__ . '/BlockRulesMiddleware.php';
    $lab = ExamLabMiddleware::split("192.168.1.3, 10.0.0.0/24\n 200.1.2.3");
    assert($lab === ['192.168.1.3', '10.0.0.0/24', '200.1.2.3']);
    assert(ExamLabMiddleware::split('') === []);
    assert(ExamLabMiddleware::allows($lab, '192.168.1.3'));
    assert(ExamLabMiddleware::allows($lab, '10.0.0.77'));
    assert(!ExamLabMiddleware::allows($lab, '192.168.1.10'));
    assert(!ExamLabMiddleware::allows($lab, ''));
    echo "ok\n";
}
