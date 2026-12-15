<?php

namespace PatitoOnlineJudge\Presentation\Middleware;

use PatitoOnlineJudge\Config\DatabaseConnector;

// While a contest marked as real exam (contest.is_exam) is running and has lab IPs (exam_lab_ips),
// every page of that contest (any request with cid) only opens from those IPs. Staff are never blocked.
class ExamLabMiddleware
{
    public function handle()
    {
        $cid = (int) ($_GET['cid'] ?? $_POST['cid'] ?? 0);
        if ($cid <= 0 || $this->isStaff()) {
            return;
        }

        try {
            $statement = (new DatabaseConnector())->getConnection()->prepare(
                "SELECT exam_lab_ips FROM contest
                 WHERE contest_id = :cid AND is_exam = 1 AND :now BETWEEN start_time AND end_time"
            );
            $statement->execute([':cid' => $cid, ':now' => date('Y-m-d H:i:s')]);
            $labIps = (string) $statement->fetchColumn();
        } catch (\Throwable $e) {
            return; // columns missing or database down: the contest pages report their own errors
        }

        $allowed = self::split($labIps);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        // A Docker address means nginx did not get the real client IP (see nginx.conf set_real_ip_from):
        // blocking it would lock out the whole lab, so it is let through like the API's monitor ignores it.
        if (!$allowed || self::allows($allowed, $ip) || BlockRulesMiddleware::ipMatches($ip, '172.16.0.0/12')) {
            return;
        }

        http_response_code(403);
        $this->render($cid, $ip, $allowed);
        exit;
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

    private function isStaff(): bool
    {
        foreach (['Administrador', 'Docente', 'Auxiliar'] as $role) {
            if (($_SESSION[$role] ?? '') === $role) {
                return true;
            }
        }
        return false;
    }

    private function render(int $cid, string $ip, array $allowed)
    {
        $e = fn($text) => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $lab = implode(', ', array_map($e, $allowed));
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
    <p>No puedes ingresar desde esta computadora. El examen solo se puede dar desde: <code>{$lab}</code></p>
    <p>Tu IP: <code>{$e($ip)}</code></p>
    <p>Si es un error, contacta con el administrador del examen.</p>
  </div>
  <p><a href="contest.php">Volver a concursos</a> · <a href="logout.php">Cerrar sesión</a></p>
</div>
</body>
</html>
HTML;
    }
}

// Self-check: php ExamLabMiddleware.php
if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once __DIR__ . '/BlockRulesMiddleware.php';
    $lab = ExamLabMiddleware::split("192.168.1.3, 10.0.0.0/24\n 200.1.2.3");
    assert($lab === ['192.168.1.3', '10.0.0.0/24', '200.1.2.3']);
    assert(ExamLabMiddleware::allows($lab, '192.168.1.3'));
    assert(ExamLabMiddleware::allows($lab, '10.0.0.77'));
    assert(!ExamLabMiddleware::allows($lab, '192.168.1.10'));
    assert(!ExamLabMiddleware::allows($lab, ''));
    echo "ok\n";
}
