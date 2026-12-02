<?php
// Authentification.php — Session, login, logout, CSRF
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Utilisateur.php';

// Démarrage de session sécurisé
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

final class Authentification
{
    private Utilisateur $utilisateur;

    public function __construct()
    {
        $this->utilisateur = new Utilisateur();
    }

    /**
     * Tente la connexion.
     * @return array{success:bool, message:string, user?:array}
     */
    public function login(string $email, string $password): array
    {
        // Anti bruteforce simple : 5 essais / 15 min
        $_SESSION['attempts']  ??= 0;
        $_SESSION['last_try']  ??= 0;

        if ($_SESSION['attempts'] >= 5 && (time() - $_SESSION['last_try']) < 900) {
            return ['success' => false,
                    'message' => 'Trop de tentatives. Réessayez dans 15 minutes.'];
        }

        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return ['success' => false, 'message' => 'Identifiants invalides.'];
        }

        $user = $this->utilisateur->verify($email, $password);
        if ($user === null) {
            $_SESSION['attempts']++;
            $_SESSION['last_try'] = time();
            return ['success' => false, 'message' => 'Email ou mot de passe incorrect.'];
        }

        // Régénération de l'ID de session
        session_regenerate_id(true);
        $_SESSION['admin_id']  = (int)$user['id'];
        $_SESSION['admin_nom'] = $user['nom'];
        $_SESSION['admin_email'] = $user['email'];
        $_SESSION['attempts']  = 0;

        return ['success' => true, 'message' => 'Connexion réussie.', 'user' => $user];
    }

    /** Déconnexion complète */
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Vrai si connecté */
    public function isLogged(): bool
    {
        return !empty($_SESSION['admin_id']);
    }

    /** Redirige si non connecté */
    public function requireLogin(string $redirect = 'conexionuse.php'): void
    {
        if (!$this->isLogged()) {
            header('Location: ' . $redirect);
            exit;
        }
    }

    /** Infos de l'utilisateur courant */
    public function currentUser(): ?array
    {
        if (!$this->isLogged()) return null;
        return $this->utilisateur->findById((int)$_SESSION['admin_id']);
    }

    /** Génère / récupère le token CSRF */
    public function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    /** Vérifie un token CSRF */
    public function checkCsrf(?string $token): bool
    {
        return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token ?? '');
    }
}

/** Helper d'échappement HTML */
function h(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}