<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api\Reports;

use Magentopos\Pos\Controller\Api\AbstractApi;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Integration\Model\Oauth\TokenFactory;

class ProfitLoss extends AbstractApi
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

        $where = 'o.created_at BETWEEN :from AND :to AND o.state != :state AND oi.parent_item_id IS NULL';
        $bind = ['from' => $from, 'to' => $to, 'state' => 'canceled'];
        if ($storeId > 0) {
            $where .= ' AND oi.store_id = :store_id';
            $bind['store_id'] = $storeId;
        }

        $totalsSql = sprintf(
            'SELECT ' .
            'SUM(oi.base_row_total) AS gross_sales, ' .
            'SUM(ABS(oi.base_discount_amount)) AS discounts, ' .
            'SUM(oi.base_amount_refunded) AS refunded, ' .
            'SUM(COALESCE(oi.base_cost, 0) * COALESCE(oi.qty_ordered, 0)) AS cogs ' .
            'FROM sales_order_item oi ' .
            'INNER JOIN sales_order o ON o.entity_id = oi.order_id ' .
            'WHERE %s',
            $where
        );

        $totals = $connection->fetchRow($totalsSql, $bind);
        $grossSales = (float) ($totals['gross_sales'] ?? 0);
        $discounts = (float) ($totals['discounts'] ?? 0);
        $refunded = (float) ($totals['refunded'] ?? 0);
        $cogs = (float) ($totals['cogs'] ?? 0);
        $netSales = $grossSales - $discounts - $refunded;
        $grossProfit = $netSales - $cogs;
        $margin = $netSales > 0 ? ($grossProfit / $netSales) * 100 : 0;

        $dailySql = sprintf(
            'SELECT DATE(o.created_at) AS day, ' .
            'SUM(oi.base_row_total) AS gross_sales, ' .
            'SUM(ABS(oi.base_discount_amount)) AS discounts, ' .
            'SUM(oi.base_amount_refunded) AS refunded, ' .
            'SUM(COALESCE(oi.base_cost, 0) * COALESCE(oi.qty_ordered, 0)) AS cogs ' .
            'FROM sales_order_item oi ' .
            'INNER JOIN sales_order o ON o.entity_id = oi.order_id ' .
            'WHERE %s ' .
            'GROUP BY DATE(o.created_at) ORDER BY day ASC',
            $where
        );

        $daily = $connection->fetchAll($dailySql, $bind);

        return $this->jsonResponse([
            'from' => $from,
            'to' => $to,
            'store_id' => $storeId,
            'totals' => [
                'gross_sales' => $grossSales,
                'discounts' => $discounts,
                'refunded' => $refunded,
                'net_sales' => $netSales,
                'cogs' => $cogs,
                'gross_profit' => $grossProfit,
                'margin' => $margin,
            ],
            'daily' => array_map(function (array $row): array {
                return [
                    'day' => (string) $row['day'],
                    'gross_sales' => (float) $row['gross_sales'],
                    'discounts' => (float) $row['discounts'],
                    'refunded' => (float) $row['refunded'],
                    'cogs' => (float) $row['cogs'],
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
