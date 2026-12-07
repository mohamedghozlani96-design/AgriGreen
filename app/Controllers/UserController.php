<?php
declare(strict_types=1);

final class UserController
{
    public function __construct(private PDO $db) {}

    public function byEmail(string $email): ?array
    {
        $query = $this->db->prepare('SELECT id, username AS name, email, password AS password_hash, role, session_version FROM users WHERE email = ?');
        $query->execute([$email]);
        return $query->fetch() ?: null;
    }

    public function byId(int $id): ?array
    {
        $query = $this->db->prepare('SELECT id, username AS name, email, role, session_version FROM users WHERE id = ?');
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public function all(): array
    {
        return $this->db->query('SELECT id, username AS name, email, role FROM users ORDER BY name, id')->fetchAll();
    }

    public function create(UserModel $user): void
    {
        $query = $this->db->prepare('INSERT INTO users (username, email, role, password) VALUES (?, ?, ?, ?)');
        $query->execute([$user->name, $user->email, $user->role, password_hash($user->password, PASSWORD_DEFAULT)]);
    }

    // Serialize administrative writes and recheck both accounts inside the transaction.
    public function manage(int $actor, int $version, int $target, string $action, ?UserModel $user): void
    {
        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('SELECT id, role, session_version FROM users WHERE id IN (?, ?) ORDER BY id FOR UPDATE');
            $query->execute([$actor, $target]);
            $accounts = array_column($query->fetchAll(), null, 'id');
            if (($accounts[$actor]['role'] ?? '') !== 'admin' || (int) $accounts[$actor]['session_version'] !== $version) {
                throw new DomainException('Votre autorisation a changé. Reconnectez-vous.');
            }
            if ($action === 'create') {
                $this->create($user);
            } else {
                if (!isset($accounts[$target])) {
                    throw new DomainException('Compte introuvable.');
                }
                if ($actor === $target && ($action === 'delete' || $user->role !== 'admin')) {
                    throw new DomainException('Vous devez conserver votre propre accès administrateur.');
                }
                if ($action === 'delete') {
                    $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$target]);
                } else {
                    $sql = 'UPDATE users SET username = ?, email = ?, role = ?, session_version = session_version + 1';
                    $params = [$user->name, $user->email, $user->role];
                    if ($user->password !== '') {
                        $sql .= ', password = ?';
                        $params[] = password_hash($user->password, PASSWORD_DEFAULT);
                    }
                    $params[] = $target;
                    $this->db->prepare($sql . ' WHERE id = ?')->execute($params);
                }
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
