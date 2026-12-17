<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /** Titre affiché dans la barre du haut, par défaut remplacé par chaque contrôleur. */
    protected string $title = '';

    public function __construct(
        protected Database $db,
        protected Request $request,
        protected Session $session,
        protected string $route,
    ) {
    }

    /** @param array<string,mixed> $data */
    protected function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        echo View::render($view, $data + [
            'route'   => $this->route,
            'title'   => $this->title,
            'flashes' => $this->session->pullFlashes(),
        ]);
    }

    /** Redirection (Post/Redirect/Get) vers une page de l'application. */
    protected function redirect(string $route, array $params = []): never
    {
        header('Location: ' . url($route, $params));
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $this->session->flash($type, $message);
    }

    /** Vérifie le jeton CSRF d'un POST ; sinon message d'erreur et retour à la page. */
    protected function checkCsrf(array $backParams = []): void
    {
        if (!$this->session->verifyCsrf($this->request->post('_csrf'))) {
            $this->flash('error', 'Session expirée ou formulaire invalide. Veuillez réessayer.');
            $this->redirect($this->route, $backParams);
        }
    }
}
