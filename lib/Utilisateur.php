<?php
// lib/Utilisateur.php — Accès aux comptes administrateurs (authentification)
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

/**
 * Classe attendue par Authentification (conexionuse.php / espace_utilisateur.php).
 *
 * Le fichier porte volontairement un autre chemin que la page `utilisateur.php`
 * pour éviter la collision de noms sous Windows (système de fichiers insensible
 * à la casse) : `require 'Utilisateur.php'` chargeait la page HTML au lieu de la classe.
 */
final class Utilisateur
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getPDO();
    }

    /**
     * Vérifie un couple email / mot de passe.
     * @return array{id:int,nom:string,email:string}|null
     */
    public function verify(string $email, string $password): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nom, email, mot_de_passe FROM administrateurs WHERE email = ? LIMIT 1'
        );
        $stmt->execute([trim($email)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['mot_de_passe'])) {
            return null;
        }

        return [
            'id'    => (int) $user['id'],
            'nom'   => (string) $user['nom'],
            'email' => (string) $user['email'],
        ];
    }

    /** @return array{id:int,nom:string,email:string}|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, nom, email FROM administrateurs WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        return [
            'id'    => (int) $user['id'],
            'nom'   => (string) $user['nom'],
            'email' => (string) $user['email'],
        ];
    }

    /** @return array<int,array{id:int,nom:string,email:string}> */
    public function all(): array
    {
        return $this->pdo->query('SELECT id, nom, email FROM administrateurs ORDER BY nom ASC')->fetchAll();
    }
}
