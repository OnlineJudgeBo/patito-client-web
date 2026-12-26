<?php

namespace PatitoOnlineJudge\Presentation\Middleware;

use PatitoOnlineJudge\Config\DatabaseConnector;
use PatitoOnlineJudge\Core\Domain\Abstractions\Services\ILoginService;

// An administrator hid this user's name (admin API, table user_rename): the account was renamed to a
// placeholder, shown everywhere as "Usuario oculto". Until the user picks a new name every page shows
// this form instead (so nothing can be submitted); only logout gets through.
class UserNameMiddleware
{
    public function handle()
    {
        $userId = (string) ($_SESSION['user_id'] ?? '');
        if ($userId === '' || preg_match('#/logout\.php$#', parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '')) {
            return;
        }

        try {
            $statement = (new DatabaseConnector())->getConnection()->prepare(
                "SELECT old_user_id, reason FROM user_rename WHERE user_id = :user AND renamed_at IS NULL LIMIT 1"
            );
            $statement->execute([':user' => $userId]);
            $pending = $statement->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return; // user_rename not created yet
        }
        if (!$pending) {
            return;
        }

        // Only here, since this request ends in this page: the pages require_once the same container.
        $container = require __DIR__ . '/../../../public/Routing/container.php';

        $error = '';
        $value = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['new_user_id'])) {
            $value = trim((string) $_POST['new_user_id']);
            try {
                $newUserId = $container->get(ILoginService::class)->chooseNewUserId($userId, $value);
                $this->render(null, $newUserId, '', '');
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }
        $this->render($pending, null, $value, $error);
    }

    private function render(?array $pending, ?string $done, string $value, string $error)
    {
        http_response_code($done === null ? 403 : 200);
        $e = fn($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
        if ($done !== null) {
            $body = "<h1>Listo</h1><p>Tu nombre de usuario ahora es <b>{$e($done)}</b>. Desde hoy inicia sesión con ese nombre; tu contraseña es la misma.</p>
                <p><a class=\"button\" href=\"index.php\">Continuar</a></p>";
        } else {
            $reason = empty($pending['reason']) ? '' : "<p>Motivo: {$e($pending['reason'])}</p>";
            $errorHtml = $error === '' ? '' : "<p class=\"error\">{$e($error)}</p>";
            $body = <<<HTML
<h1>Elige un nuevo nombre de usuario</h1>
<p>Tu nombre de usuario <b>{$e($pending['old_user_id'])}</b> no es apropiado para una plataforma que usan estudiantes de todas las edades.</p>
{$reason}
<p>Tu cuenta y tus envíos siguen intactos. Mientras tanto tu nombre aparece como "Usuario oculto" y no puedes enviar soluciones.</p>
<form method="post">
  <label for="new_user_id">Nuevo nombre de usuario</label>
  <input id="new_user_id" name="new_user_id" value="{$e($value)}" required minlength="3" maxlength="20" pattern="[A-Za-z0-9_]+" autofocus>
  <small>De 3 a 20 caracteres: letras, números o guion bajo.</small>
  {$errorHtml}
  <button type="submit">Guardar</button>
</form>
HTML;
        }
        echo <<<HTML
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nombre de usuario</title>
<style>
  body { margin: 0; font-family: system-ui, sans-serif; background: #f6f6f6; color: #222; }
  .box { max-width: 560px; margin: 10vh auto; padding: 24px; background: #fff; border: 1px solid #ddd; border-radius: 6px; }
  h1 { margin: 0 0 12px; font-size: 1.5rem; }
  p { line-height: 1.5; }
  label { display: block; font-weight: 600; margin-top: 16px; }
  input { width: 100%; box-sizing: border-box; padding: 8px; font-size: 1rem; margin: 6px 0; }
  small { color: #666; }
  .error { color: #b91c1c; font-weight: 600; }
  button, .button { display: inline-block; margin-top: 12px; padding: 8px 18px; background: #1d4ed8; color: #fff; border: 0; border-radius: 4px; font-size: 1rem; text-decoration: none; cursor: pointer; }
</style>
</head>
<body>
<div class="box">
{$body}
</div>
<p style="text-align:center"><a href="logout.php">Cerrar sesión</a></p>
</body>
</html>
HTML;
        exit;
    }
}
