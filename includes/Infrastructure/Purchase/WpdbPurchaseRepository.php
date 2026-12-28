<?php
/**
 * Wpdb Purchase Repository.
 *
 * @package WPAcademy\Infrastructure\Purchase
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Purchase;

use WPAcademy\Domain\Purchase\Purchase;
use WPAcademy\Domain\Purchase\PurchaseRepositoryInterface;

class WpdbPurchaseRepository implements PurchaseRepositoryInterface
{
    private \wpdb $wpdb;
    private string $tableName;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->tableName = $wpdb->prefix . 'academy_purchases';
    }

    public function create(Purchase $purchase): Purchase
    {
        $data = [
            'user_id'            => $purchase->getUserId(),
            'product_type'       => $purchase->getProductType(),
            'product_id'         => $purchase->getProductId(),
            'amount_minor_units' => $purchase->getAmountMinorUnits(),
            'currency'           => $purchase->getCurrency(),
            'status'             => $purchase->getStatus(),
            'provider'           => $purchase->getProvider(),
            'provider_reference' => $purchase->getProviderReference(),
            'created_at'         => $purchase->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at'         => $purchase->getUpdatedAt()->format('Y-m-d H:i:s'),
        ];

        $format = ['%d', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s'];

        $result = $this->wpdb->insert($this->tableName, $data, $format);

        if ($result === false) {
            throw new \RuntimeException("Failed to create purchase: " . $this->wpdb->last_error);
        }

        $id = (int) $this->wpdb->insert_id;

        return new Purchase(
            $purchase->getUserId(),
            $purchase->getProductType(),
            $purchase->getProductId(),
            $purchase->getAmountMinorUnits(),
            $purchase->getCurrency(),
            $purchase->getStatus(),
            $purchase->getProvider(),
            $purchase->getProviderReference(),
            $purchase->getCreatedAt(),
            $purchase->getUpdatedAt(),
            $id
        );
    }

    public function findById(int $id): ?Purchase
    {
        $query = $this->wpdb->prepare("SELECT * FROM {$this->tableName} WHERE id = %d", $id);
        $row = $this->wpdb->get_row($query, ARRAY_A);
        return $row ? $this->mapRowToPurchase($row) : null;
    }

    public function findByUser(int $userId): array
    {
        $query = $this->wpdb->prepare("SELECT * FROM {$this->tableName} WHERE user_id = %d ORDER BY created_at DESC", $userId);
        return $this->getResults($query);
    }

    public function findByProviderReference(string $provider, string $reference): array
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE provider = %s AND provider_reference = %s ORDER BY created_at DESC",
            $provider,
            $reference
        );
        return $this->getResults($query);
    }

    public function findByProduct(string $productType, int $productId): array
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE product_type = %s AND product_id = %d ORDER BY created_at DESC",
            $productType,
            $productId
        );
        return $this->getResults($query);
    }

    private function getResults(string $query): array
    {
        $rows = $this->wpdb->get_results($query, ARRAY_A);
        $purchases = [];
        if ($rows) {
            foreach ($rows as $row) {
                $purchases[] = $this->mapRowToPurchase($row);
            }
        }
        return $purchases;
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

        $purchases = [];
        if ($rows) {
            foreach ($rows as $row) {
                $purchases[] = $this->mapRowToPurchase($row);
            }
        }
        return $purchases;
    }

    public function countAll(): int
    {
        return (int) $this->wpdb->get_var("SELECT COUNT(id) FROM {$this->tableName}");
    }

    private function mapRowToPurchase(array $row): Purchase
    {
        return new Purchase(
            (int) $row['user_id'],
            $row['product_type'],
            (int) $row['product_id'],
            (int) $row['amount_minor_units'],
            $row['currency'],
            $row['status'],
            $row['provider'],
            $row['provider_reference'],
            new \DateTimeImmutable($row['created_at']),
            new \DateTimeImmutable($row['updated_at']),
            (int) $row['id']
        );
    }
}
