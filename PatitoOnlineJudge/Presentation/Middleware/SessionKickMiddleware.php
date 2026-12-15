<?php

namespace PatitoOnlineJudge\Presentation\Middleware;

use PatitoOnlineJudge\Config\DatabaseConnector;

// Staff log a user out from the exam monitor (admin API, table session_kick): a row with that user and
// either this browser's exam_device cookie or an empty device closes every session of the user that
// started before kicked_at. A later login is not affected.
class SessionKickMiddleware
{
    public function handle()
    {
        $userId = (string) ($_SESSION['user_id'] ?? '');
        if ($userId === '') {
            return;
        }

        try {
            $db = (new DatabaseConnector())->getConnection(); // also sets the La Paz time zone used below
            if (empty($_SESSION['session_since'])) {
                $_SESSION['session_since'] = date('Y-m-d H:i:s');
            }
            $statement = $db->prepare(
                "SELECT 1 FROM session_kick
                 WHERE site_id = :site AND user_id = :user AND device IN ('', :device) AND kicked_at >= :since
                 LIMIT 1"
            );
            $statement->execute([
                ':site' => (int) ($_SERVER['SITE_ID'] ?? 0),
                ':user' => $userId,
                ':device' => (string) ($_COOKIE['exam_device'] ?? ''),
                ':since' => $_SESSION['session_since'],
            ]);
            if (!$statement->fetchColumn()) {
                return;
            }
        } catch (\Throwable $e) {
            return; // session_kick not created yet
        }

        // Same as logout.php, plus the API tokens set at login.
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        foreach (['accessToken', 'refreshToken', 'user_id'] as $cookie) {
            setcookie($cookie, '', time() - 42000, '/');
        }
        session_destroy();
        header('Location: login.php');
        exit;
    }
}
