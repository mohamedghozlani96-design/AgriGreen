<?php
declare(strict_types=1);

final class ParcelleModel
{
    public function __construct(private PDO $db) {}

    public function list(string $table, int $owner, bool $archived, bool $presentation = false): array
    {
        $condition = $archived ? 'IS NOT NULL' : 'IS NULL';
        $fields = $presentation
            ? ($table === 'parcelles'
                ? ', d.sol, d.statut, d.description, (d.photo_type IS NOT NULL) AS photo, (d.carte_type IS NOT NULL) AS carte'
                : ', d.recolte, d.statut, d.variete, d.notes, d.illustration, (d.photo_type IS NOT NULL) AS photo')
            : '';
        $parcelJoin = $presentation ? 'LEFT JOIN parcelle_presentation d ON d.parcelle_id = p.id' : '';
        $cropJoin = $presentation ? 'LEFT JOIN culture_presentation d ON d.culture_id = c.id' : '';
        $sql = $table === 'parcelles'
            ? "SELECT p.*$fields FROM parcelles p $parcelJoin
               WHERE p.proprietaire_id = ? AND p.archived_at $condition ORDER BY p.nom, p.id"
            : "SELECT c.*, p.nom AS parcelle$fields FROM cultures c JOIN parcelles p ON p.id = c.parcelle_id $cropJoin
               WHERE p.proprietaire_id = ? AND c.archived_at $condition ORDER BY c.nom, c.id";
        return $this->query($sql, [$owner])->fetchAll();
    }

    public function image(string $kind, int $id, int $owner): ?array
    {
        $sql = match ($kind) {
            'culture' => 'SELECT d.photo_type AS mime, d.photo AS bytes FROM culture_presentation d
                JOIN cultures c ON c.id = d.culture_id JOIN parcelles p ON p.id = c.parcelle_id
                WHERE c.id = ? AND p.proprietaire_id = ? AND d.photo_type IS NOT NULL',
            'photo' => 'SELECT d.photo_type AS mime, d.photo AS bytes FROM parcelle_presentation d
                JOIN parcelles p ON p.id = d.parcelle_id WHERE p.id = ? AND p.proprietaire_id = ? AND d.photo_type IS NOT NULL',
            'carte' => 'SELECT d.carte_type AS mime, d.carte AS bytes FROM parcelle_presentation d
                JOIN parcelles p ON p.id = d.parcelle_id WHERE p.id = ? AND p.proprietaire_id = ? AND d.carte_type IS NOT NULL',
            default => null,
        };
        return $sql === null ? null : ($this->query($sql, [$id, $owner])->fetch() ?: null);
    }

    public function change(
        string $table, string $action, int $id, int $owner, array $data, ?array $presentation = null, array $images = []
    ): int
    {
        if (!in_array($table, ['parcelles', 'cultures'], true)) {
            throw new DomainException('Entité non autorisée.');
        }
        $this->db->beginTransaction();
        try {
            // Serialise writes for the same farm, including changes to its cultures.
            $this->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$owner]);
            $parcels = array_column($this->list('parcelles', $owner, false), null, 'id');
            $active = array_column($this->list($table, $owner, false), null, 'id');
            $archived = array_column($this->list($table, $owner, true), null, 'id');
            $record = ($active + $archived)[$id] ?? null;
            if ($action !== 'create' && !$record) {
                throw new DomainException('Cet élément est indisponible.');
            }
            if (in_array($action, ['update', 'archive', 'delete-active'], true) && !isset($active[$id])
                || in_array($action, ['restore', 'delete'], true) && !isset($archived[$id])) {
                throw new DomainException('Cette action ne correspond pas à l’état de cet élément.');
            }
            if ($table === 'parcelles') {
                $cultures = array_filter($this->list('cultures', $owner, false),
                    static fn(array $culture): bool => (int) $culture['parcelle_id'] === $id);
                if ($action === 'archive' && $cultures) {
                    throw new DomainException('Archivez les cultures actives de cette parcelle avant de continuer.');
                }
                if (in_array($action, ['delete', 'delete-active'], true)
                    && $this->query('SELECT 1 FROM cultures WHERE parcelle_id = ? LIMIT 1', [$id])->fetchColumn()) {
                    throw new DomainException('Supprimez ou déplacez les cultures associées avant de supprimer cette parcelle.');
                }
                if ($action === 'update') {
                    $occupied = array_sum(array_map(static fn(array $crop): float => (float)$crop['superficie'], $cultures));
                    if ($occupied > (float)$data['superficie'] + 0.00001) {
                        throw new DomainException('La superficie de la parcelle doit couvrir la somme des cultures actives.');
                    }
                }
            } elseif (in_array($action, ['create', 'update', 'restore'], true)) {
                $values = $action === 'restore' ? $record : $data;
                $parcel = $parcels[$values['parcelle_id']] ?? null;
                if (!$parcel) {
                    throw new DomainException('Choisissez une parcelle active de votre exploitation.');
                }
                $otherCrops = array_filter($this->list('cultures', $owner, false),
                    static fn(array $crop): bool => (int)$crop['parcelle_id'] === (int)$values['parcelle_id']
                        && ($action !== 'update' || (int)$crop['id'] !== $id));
                $occupied = array_sum(array_map(static fn(array $crop): float => (float)$crop['superficie'], $otherCrops));
                if (!AreaRules::fits($parcel['superficie'], $occupied, $values['superficie'])) {
                    throw new DomainException('La superficie cumulée des cultures actives dépasse celle de la parcelle.');
                }
            }
            $id = $this->write($table, $action, $id, $owner, $data);
            if ($presentation !== null) {
                $this->savePresentation($table, $id, $presentation, $images);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                try {
                    $this->db->rollBack();
                } catch (Throwable) {
                }
            }
            throw $error;
        }
    }

    private function write(string $table, string $action, int $id, int $owner, array $data): int
    {
        if ($action === 'create' || $action === 'update') {
            $columns = $table === 'parcelles' ? ['nom', 'superficie', 'localisation'] : ['nom', 'superficie', 'parcelle_id', 'plantation'];
            if ($action === 'create' && $table === 'parcelles') {
                $columns[] = 'proprietaire_id';
                $data['proprietaire_id'] = $owner;
            }
            $values = array_map(static fn(string $column) => $data[$column], $columns);
            if ($action === 'create') {
                $names = implode(', ', $columns);
                $params = implode(', ', array_fill(0, count($columns), '?'));
                $this->query("INSERT INTO $table ($names) VALUES ($params)", $values);
                return (int) $this->db->lastInsertId();
            } else {
                $assignments = implode(' = ?, ', $columns) . ' = ?';
                $this->query("UPDATE $table SET $assignments WHERE id = ?", [...$values, $id]);
            }
            return $id;
        }
        if (in_array($action, ['delete', 'delete-active'], true)) {
            $this->query("DELETE FROM $table WHERE id = ?", [$id]);
            return $id;
        }
        $date = $action === 'archive' ? 'CURRENT_TIMESTAMP' : 'NULL';
        $this->query("UPDATE $table SET archived_at = $date WHERE id = ?", [$id]);
        return $id;
    }

    private function savePresentation(string $table, int $id, array $fields, array $images): void
    {
        [$store, $key, $columns, $slots] = $table === 'parcelles'
            ? ['parcelle_presentation', 'parcelle_id', ['sol','statut','description'], ['photo','carte']]
            : ['culture_presentation', 'culture_id', ['recolte','statut','variete','notes','illustration'], ['photo']];
        $columns = array_values(array_intersect($columns, array_keys($fields)));
        if ($columns) {
            $names = implode(', ', $columns);
            $params = implode(', ', array_fill(0, count($columns) + 1, '?'));
            $updates = implode(' = ?, ', $columns) . ' = ?';
            $values = array_map(static fn(string $name) => $fields[$name], $columns);
            $this->query("INSERT INTO $store ($key, $names) VALUES ($params) ON DUPLICATE KEY UPDATE $updates",
                [$id, ...$values, ...$values]);
        }
        foreach ($slots as $slot) {
            if (array_key_exists($slot, $images)) {
                $image = $images[$slot];
                if ($image !== null) {
                    $maxPacket = $this->maxPacketBytes();
                    $safeLimit = $maxPacket > 131072 ? ($maxPacket - 65536) : $maxPacket;
                    if ($safeLimit > 0 && strlen($image['bytes']) > $safeLimit) {
                        $kb = (int) floor($safeLimit / 1024);
                        throw new DomainException(
                            'L’image est trop volumineuse pour la limite du serveur MySQL (' . $kb . ' Ko max). Choisissez une image plus légère.'
                        );
                    }
                }
                $statement = $this->db->prepare("UPDATE $store SET {$slot}_type = ?, $slot = ? WHERE $key = ?");
                $statement->bindValue(1, $image['mime'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $statement->bindValue(2, $image['bytes'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
                $statement->bindValue(3, $id, PDO::PARAM_INT);
                $statement->execute();
            }
        }
    }

    private function maxPacketBytes(): int
    {
        try {
            $row = $this->db->query("SHOW VARIABLES LIKE 'max_allowed_packet'")->fetch();
            return isset($row['Value']) ? (int) $row['Value'] : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    private function query(string $sql, array $params): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
