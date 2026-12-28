<?php
/**
 * Wpdb Entitlement Repository.
 *
 * @package WPAcademy\Infrastructure\Entitlement
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Entitlement;

use WPAcademy\Domain\Entitlement\Entitlement;
use WPAcademy\Domain\Entitlement\EntitlementRepositoryInterface;

class WpdbEntitlementRepository implements EntitlementRepositoryInterface
{
    private \wpdb $wpdb;
    private string $tableName;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->tableName = $wpdb->prefix . 'academy_entitlements';
    }

    public function create(Entitlement $entitlement): Entitlement
    {
        $data = [
            'user_id'       => $entitlement->getUserId(),
            'resource_type' => $entitlement->getResourceType(),
            'resource_id'   => $entitlement->getResourceId(),
            'source'        => $entitlement->getSource(),
            'purchase_id'   => $entitlement->getPurchaseId(),
            'status'        => $entitlement->getStatus(),
            'granted_at'    => $entitlement->getGrantedAt()->format('Y-m-d H:i:s'),
            'expires_at'    => $entitlement->getExpiresAt() ? $entitlement->getExpiresAt()->format('Y-m-d H:i:s') : null,
            'revoked_at'    => $entitlement->getRevokedAt() ? $entitlement->getRevokedAt()->format('Y-m-d H:i:s') : null,
            'created_at'    => $entitlement->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at'    => $entitlement->getUpdatedAt()->format('Y-m-d H:i:s'),
        ];

        $format = ['%d', '%s', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s'];
        
        // Handling NULL correctly for purchase_id by omitting format specifier if null
        // However, wpdb insert handles %d mapped to null securely on modern WP, 
        // but just to be strictly correct with wpdb:
        if ($data['purchase_id'] === null) {
            $format[4] = null; // Tell wpdb it's literally NULL if wpdb version requires it
        }

        $result = $this->wpdb->insert($this->tableName, $data, $format);

        if ($result === false) {
            throw new \RuntimeException("Failed to create entitlement: " . $this->wpdb->last_error);
        }

        $id = (int) $this->wpdb->insert_id;

        return new Entitlement(
            $entitlement->getUserId(),
            $entitlement->getResourceType(),
            $entitlement->getResourceId(),
            $entitlement->getSource(),
            $entitlement->getPurchaseId(),
            $entitlement->getStatus(),
            $entitlement->getGrantedAt(),
            $entitlement->getExpiresAt(),
            $entitlement->getRevokedAt(),
            $entitlement->getCreatedAt(),
            $entitlement->getUpdatedAt(),
            $id
        );
    }

    public function update(Entitlement $entitlement): void
    {
        if ($entitlement->getId() === null) {
            throw new \RuntimeException("Cannot update entitlement without ID.");
        }

        $data = [
            'status'     => $entitlement->getStatus(),
            'expires_at' => $entitlement->getExpiresAt() ? $entitlement->getExpiresAt()->format('Y-m-d H:i:s') : null,
            'revoked_at' => $entitlement->getRevokedAt() ? $entitlement->getRevokedAt()->format('Y-m-d H:i:s') : null,
            'updated_at' => clone clone $entitlement->getUpdatedAt(),
        ];
        $data['updated_at'] = $data['updated_at']->format('Y-m-d H:i:s');

        $format = ['%s', '%s', '%s', '%s'];
        $where = ['id' => $entitlement->getId()];
        $whereFormat = ['%d'];

        $result = $this->wpdb->update($this->tableName, $data, $where, $format, $whereFormat);

        if ($result === false) {
            throw new \RuntimeException("Failed to update entitlement: " . $this->wpdb->last_error);
        }
    }

    public function findById(int $id): ?Entitlement
    {
        $query = $this->wpdb->prepare("SELECT * FROM {$this->tableName} WHERE id = %d", $id);
        $row = $this->wpdb->get_row($query, ARRAY_A);
        return $row ? $this->mapRowToEntitlement($row) : null;
    }

    public function findActiveForResource(int $userId, string $resourceType, int $resourceId): array
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE user_id = %d AND resource_type = %s AND resource_id = %d AND status = 'active' ORDER BY created_at DESC",
            $userId,
            $resourceType,
            $resourceId
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);
        
        $entitlements = [];
        if ($rows) {
            $now = new \DateTimeImmutable();
            foreach ($rows as $row) {
                $entitlement = $this->mapRowToEntitlement($row);
                // Dynamically evaluate expiration because database doesn't guarantee cron updates
                if ($entitlement->isActive()) {
                    $entitlements[] = $entitlement;
                }
            }
        }
        return $entitlements;
    }

    public function findByPurchase(int $purchaseId): ?Entitlement
    {
        $query = $this->wpdb->prepare("SELECT * FROM {$this->tableName} WHERE purchase_id = %d LIMIT 1", $purchaseId);
        $row = $this->wpdb->get_row($query, ARRAY_A);
        
        if (!$row) {
            return null;
        }

        return $this->mapRowToEntitlement($row);
    }

    public function findByUserId(int $userId): array
    {
        $query = $this->wpdb->prepare("SELECT * FROM {$this->tableName} WHERE user_id = %d ORDER BY created_at DESC", $userId);
        $rows = $this->wpdb->get_results($query, ARRAY_A);
        
        $entitlements = [];
        if ($rows) {
            foreach ($rows as $row) {
                $entitlements[] = $this->mapRowToEntitlement($row);
            }
        }
        return $entitlements;
    }

    public function findAll(int $limit, int $offset): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $entitlements = [];
        if ($rows) {
            foreach ($rows as $row) {
                $entitlements[] = $this->mapRowToEntitlement($row);
            }
        }
        return $entitlements;
    }

    public function countAll(): int
    {
        return (int) $this->wpdb->get_var("SELECT COUNT(id) FROM {$this->tableName}");
    }

    private function mapRowToEntitlement(array $row): Entitlement
    {
        return new Entitlement(
            (int) $row['user_id'],
            $row['resource_type'],
            (int) $row['resource_id'],
            $row['source'],
            isset($row['purchase_id']) ? (int) $row['purchase_id'] : null,
            $row['status'],
            new \DateTimeImmutable($row['granted_at']),
            !empty($row['expires_at']) ? new \DateTimeImmutable($row['expires_at']) : null,
            !empty($row['revoked_at']) ? new \DateTimeImmutable($row['revoked_at']) : null,
            new \DateTimeImmutable($row['created_at']),
            new \DateTimeImmutable($row['updated_at']),
            (int) $row['id']
        );
    }
}
