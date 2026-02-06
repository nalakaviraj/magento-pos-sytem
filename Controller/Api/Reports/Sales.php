<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api\Reports;

use Magentopos\Pos\Controller\Api\AbstractApi;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Integration\Model\Oauth\TokenFactory;

class Sales extends AbstractApi
{
    private ResourceConnection $resource;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        TokenFactory $tokenFactory,
        ResourceConnection $resource
    ) {
        parent::__construct($context, $jsonFactory, $tokenFactory);
        $this->resource = $resource;
    }

    public function execute()
    {
        if (!$this->authenticate()) {
            return $this->unauthorized();
        }

        [$from, $to] = $this->getDateRange();
        $storeId = (int) $this->getRequest()->getParam('store_id', 0);
        $connection = $this->resource->getConnection();

        $where = 'created_at BETWEEN :from AND :to AND state != :state';
        $bind = ['from' => $from, 'to' => $to, 'state' => 'canceled'];
        if ($storeId > 0) {
            $where .= ' AND store_id = :store_id';
            $bind['store_id'] = $storeId;
        }

        $totalsSql = sprintf(
            'SELECT COUNT(entity_id) AS orders, SUM(base_grand_total) AS gross, ' .
            'SUM(base_tax_amount) AS tax, SUM(base_discount_amount) AS discount, ' .
            'SUM(base_total_refunded) AS refunded ' .
            'FROM sales_order WHERE %s',
            $where
        );

        $totals = $connection->fetchRow($totalsSql, $bind);
        $gross = (float) ($totals['gross'] ?? 0);
        $refunded = (float) ($totals['refunded'] ?? 0);

        $dailySql = sprintf(
            'SELECT DATE(created_at) AS day, COUNT(entity_id) AS orders, ' .
            'SUM(base_grand_total) AS gross, SUM(base_tax_amount) AS tax, ' .
            'SUM(base_discount_amount) AS discount, SUM(base_total_refunded) AS refunded ' .
            'FROM sales_order WHERE %s GROUP BY DATE(created_at) ORDER BY day ASC',
            $where
        );

        $daily = $connection->fetchAll($dailySql, $bind);

        return $this->jsonResponse([
            'from' => $from,
            'to' => $to,
            'store_id' => $storeId,
            'totals' => [
                'orders' => (int) ($totals['orders'] ?? 0),
                'gross' => $gross,
                'tax' => (float) ($totals['tax'] ?? 0),
                'discount' => (float) ($totals['discount'] ?? 0),
                'refunded' => $refunded,
                'net' => $gross - $refunded,
            ],
            'daily' => array_map(function (array $row): array {
                return [
                    'day' => (string) $row['day'],
                    'orders' => (int) $row['orders'],
                    'gross' => (float) $row['gross'],
                    'tax' => (float) $row['tax'],
                    'discount' => (float) $row['discount'],
                    'refunded' => (float) $row['refunded'],
                ];
            }, $daily),
        ]);
    }

    private function getDateRange(): array
    {
        $fromParam = (string) $this->getRequest()->getParam('from', '');
        $toParam = (string) $this->getRequest()->getParam('to', '');

        $now = new \DateTimeImmutable('now');
        if ($fromParam === '' || $toParam === '') {
            $from = $now->modify('-6 days')->setTime(0, 0, 0);
            $to = $now->setTime(23, 59, 59);
        } else {
            try {
                $from = new \DateTimeImmutable($fromParam);
                $to = new \DateTimeImmutable($toParam);
                $from = $from->setTime(0, 0, 0);
                $to = $to->setTime(23, 59, 59);
            } catch (\Exception $exception) {
                $from = $now->modify('-6 days')->setTime(0, 0, 0);
                $to = $now->setTime(23, 59, 59);
            }
        }

        return [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];
    }
}
