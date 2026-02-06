<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api;

use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Integration\Model\Oauth\TokenFactory;
use Magento\Sales\Api\CreditmemoManagementInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order\CreditmemoFactory;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;

class Refund extends AbstractApi
{
    private OrderRepositoryInterface $orderRepository;
    private OrderCollectionFactory $orderCollectionFactory;
    private CreditmemoFactory $creditmemoFactory;
    private CreditmemoManagementInterface $creditmemoManagement;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        TokenFactory $tokenFactory,
        OrderRepositoryInterface $orderRepository,
        OrderCollectionFactory $orderCollectionFactory,
        CreditmemoFactory $creditmemoFactory,
        CreditmemoManagementInterface $creditmemoManagement
    ) {
        parent::__construct($context, $jsonFactory, $tokenFactory);
        $this->orderRepository = $orderRepository;
        $this->orderCollectionFactory = $orderCollectionFactory;
        $this->creditmemoFactory = $creditmemoFactory;
        $this->creditmemoManagement = $creditmemoManagement;
    }

    public function execute()
    {
        if (!$this->authenticate()) {
            return $this->unauthorized();
        }

        $payload = $this->getJsonBody();
        $orderId = (int) ($payload['order_id'] ?? 0);
        $incrementId = trim((string) ($payload['increment_id'] ?? ''));

        try {
            $order = $this->resolveOrder($orderId, $incrementId);
        } catch (LocalizedException $exception) {
            return $this->jsonResponse([
                'message' => $exception->getMessage(),
            ], 404);
        }

        if (!$order->canCreditmemo()) {
            return $this->jsonResponse([
                'message' => 'Order cannot be refunded.',
            ], 400);
        }

        $qtys = [];
        $items = $payload['items'] ?? [];
        if (is_array($items)) {
            foreach ($items as $item) {
                $itemId = (int) ($item['item_id'] ?? 0);
                $qty = (float) ($item['qty'] ?? 0);
                if ($itemId > 0 && $qty > 0) {
                    $qtys[$itemId] = $qty;
                }
            }
        }

        if (!$qtys) {
            return $this->jsonResponse([
                'message' => 'Refund items are required.',
            ], 400);
        }

        try {
            $creditmemo = $this->creditmemoFactory->createByOrder($order, ['qtys' => $qtys]);
            $this->creditmemoManagement->refund($creditmemo, false);
        } catch (LocalizedException $exception) {
            return $this->jsonResponse([
                'message' => $exception->getMessage(),
            ], 400);
        } catch (\Exception $exception) {
            return $this->jsonResponse([
                'message' => 'Unable to process the refund.',
            ], 500);
        }

        return $this->jsonResponse([
            'creditmemo_id' => (int) $creditmemo->getEntityId(),
            'order_id' => (int) $order->getEntityId(),
            'increment_id' => (string) $order->getIncrementId(),
        ], 201);
    }

    /**
     * @param int $orderId
     * @param string $incrementId
     * @return \Magento\Sales\Api\Data\OrderInterface
     * @throws LocalizedException
     */
    private function resolveOrder(int $orderId, string $incrementId)
    {
        if ($orderId > 0) {
            return $this->orderRepository->get($orderId);
        }

        if ($incrementId !== '') {
            $collection = $this->orderCollectionFactory->create();
            $collection->addFieldToFilter('increment_id', $incrementId);
            $collection->setPageSize(1);
            $order = $collection->getFirstItem();
            if ($order && $order->getEntityId()) {
                return $order;
            }
        }

        throw new LocalizedException(__('Order not found.'));
    }
}
