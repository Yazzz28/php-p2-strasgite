<?php

namespace App\Controller;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\Extension\DebugExtension;
use App\Model\DashboardChambreManager;

abstract class AbstractController
{
    protected Environment $twig;

    public function __construct()
    {
        // Every POST must carry the session's CSRF token (forms add it with {{ csrf_token }}).
        $this->checkCsrf();

        // Debug only for local development: PHP built-in server or APP_DEBUG=1.
        $debug = PHP_SAPI === 'cli-server' || getenv('APP_DEBUG') === '1';

        $loader = new FilesystemLoader(APP_VIEW_PATH);
        $this->twig = new Environment(
            $loader,
            [
                'cache' => false,
                'debug' => $debug,
            ]
        );
        if ($debug) {
            $this->twig->addExtension(new DebugExtension());
        }
        $this->twig->addGlobal('session', $_SESSION);
        $this->twig->addGlobal('csrf_token', $this->csrfToken());
        $this->twig->addGlobal('chambres', $this->showRoom());
    }

    /**
     * Stops the request unless an administrator is logged in.
     */
    protected function requireAdmin(): void
    {
        if (empty($_SESSION['islogin']) || empty($_SESSION['isadmin'])) {
            header('Location: /');
            exit();
        }
    }

    /**
     * Stops the request unless it is a POST (state-changing actions, protected by the CSRF token).
     */
    protected function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit();
        }
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function checkCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        if (!hash_equals($this->csrfToken(), (string) ($_POST['_csrf'] ?? ''))) {
            http_response_code(403);
            echo 'Jeton de sécurité invalide : rechargez la page et réessayez.';
            exit();
        }
    }

    private function showRoom()
    {
        $dashboardCManager = new DashboardChambreManager();
        $rooms = $dashboardCManager->selectAllStuff();
        return $rooms;
    }
}
