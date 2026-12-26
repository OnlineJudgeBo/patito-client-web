<?php

namespace PatitoOnlineJudge\Presentation\Middleware;

use PatitoOnlineJudge\Config\DatabaseConnector;
use PatitoOnlineJudge\Core\Domain\Abstractions\Services\ILoginService;
use PatitoOnlineJudge\Presentation\Utils\Utils;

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
        $title = 'Nombre de usuario';
        require Utils::get_current_theme() . '/choose-username.php';
        exit;
    }
}
