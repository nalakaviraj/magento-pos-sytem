<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api;

use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Integration\Model\Oauth\TokenFactory;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;

class Orders extends AbstractApi
{
    private OrderCollectionFactory $orderCollectionFactory;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        TokenFactory $tokenFactory,
        OrderCollectionFactory $orderCollectionFactory
    ) {
        parent::__construct($context, $jsonFactory, $tokenFactory);
        $this->orderCollectionFactory = $orderCollectionFactory;
    }

    public function execute()
    {
        if (!$this->authenticate()) {
            return $this->unauthorized();
        }

        $request = $this->getRequest();
        $query = trim((string) $request->getParam('q', ''));
        $limit = (int) $request->getParam('limit', 10);
        $page = (int) $request->getParam('page', 1);
        $includeItems = (bool) $request->getParam('include_items', false);

        if ($limit < 1 || $limit > 50) {
            $limit = 10;
        }
        if ($page < 1) {
            $page = 1;
        }

        $collection = $this->orderCollectionFactory->create();
        $collection->addAttributeToSelect([
            'entity_id',
            'increment_id',
            'created_at',
            'grand_total',
            'status',
            'state',
            'customer_email',
            'customer_firstname',
            'customer_lastname',
        ]);

        if ($query !== '') {
            $like = '%' . $query . '%';
            $collection->addFieldToFilter(
                ['increment_id', 'customer_email', 'customer_firstname', 'customer_lastname'],
                [['like' => $like], ['like' => $like], ['like' => $like], ['like' => $like]]
            );
        }

        $collection->setOrder('created_at', 'desc');
        $collection->setPageSize($limit);
        $collection->setCurPage($page);

        $items = [];
        foreach ($collection as $order) {
            $orderItems = [];
            if ($includeItems) {
                foreach ($order->getAllVisibleItems() as $item) {
                    $qtyOrdered = (float) $item->getQtyOrdered();
                    $qtyRefunded = (float) $item->getQtyRefunded();
                    $qtyAvailable = max(0, $qtyOrdered - $qtyRefunded);
                    $orderItems[] = [
                        'item_id' => (int) $item->getId(),
                        'sku' => (string) $item->getSku(),
                        'name' => (string) $item->getName(),
                        'qty_ordered' => $qtyOrdered,
                        'qty_refunded' => $qtyRefunded,
                        'qty_refundable' => $qtyAvailable,
                        'price' => (float) $item->getPrice(),
                        'row_total' => (float) $item->getRowTotal(),
                    ];
                }
            }

            $items[] = [
                'order_id' => (int) $order->getEntityId(),
                'increment_id' => (string) $order->getIncrementId(),
                'created_at' => (string) $order->getCreatedAt(),
                'status' => (string) $order->getStatus(),
                'state' => (string) $order->getState(),
                'grand_total' => (float) $order->getGrandTotal(),
                'customer' => trim((string) $order->getCustomerFirstname() . ' ' . (string) $order->getCustomerLastname()),
                'customer_email' => (string) $order->getCustomerEmail(),
                'items' => $orderItems,
            ];
        }

        return $this->jsonResponse([
            'query' => $query,
            'page' => $page,
            'count' => count($items),
            'items' => $items,
        ]);
    }
}
