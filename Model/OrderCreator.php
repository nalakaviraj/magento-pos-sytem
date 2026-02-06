<?php
declare(strict_types=1);

namespace Magentopos\Pos\Model;

use Magento\Framework\DB\TransactionFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Service\InvoiceService;
use Magento\Sales\Model\Order\ShipmentFactory;

class OrderCreator
{
    private QuoteBuilder $quoteBuilder;
    private CartRepositoryInterface $quoteRepository;
    private CartManagementInterface $cartManagement;
    private OrderRepositoryInterface $orderRepository;
    private InvoiceService $invoiceService;
    private ShipmentFactory $shipmentFactory;
    private TransactionFactory $transactionFactory;

    public function __construct(
        QuoteBuilder $quoteBuilder,
        CartRepositoryInterface $quoteRepository,
        CartManagementInterface $cartManagement,
        OrderRepositoryInterface $orderRepository,
        InvoiceService $invoiceService,
        ShipmentFactory $shipmentFactory,
        TransactionFactory $transactionFactory
    ) {
        $this->quoteBuilder = $quoteBuilder;
        $this->quoteRepository = $quoteRepository;
        $this->cartManagement = $cartManagement;
        $this->orderRepository = $orderRepository;
        $this->invoiceService = $invoiceService;
        $this->shipmentFactory = $shipmentFactory;
        $this->transactionFactory = $transactionFactory;
    }

    /**
     * @param array $payload
     * @param int|null $adminUserId
     * @return array
     * @throws LocalizedException
     */
    public function create(array $payload, ?int $adminUserId = null): array
    {
        $quote = $this->quoteBuilder->build($payload);
        $this->quoteRepository->save($quote);

        $orderId = $this->cartManagement->placeOrder($quote->getId());
        $order = $this->orderRepository->get($orderId);

        if ($adminUserId) {
            $order->addCommentToStatusHistory('POS order created by admin #' . $adminUserId);
            $this->orderRepository->save($order);
        }

        $invoiceId = null;
        if ($order->canInvoice()) {
            $invoice = $this->invoiceService->prepareInvoice($order);
            $invoice->setRequestedCaptureCase(Invoice::CAPTURE_OFFLINE);
            $invoice->register();

            $transaction = $this->transactionFactory->create();
            $transaction->addObject($invoice);
            $transaction->addObject($invoice->getOrder());
            $transaction->save();
            $invoiceId = (int) $invoice->getEntityId();
        }

        $shipmentId = null;
        if (!$order->getIsVirtual() && $order->canShip()) {
            $qtys = [];
            foreach ($order->getAllItems() as $item) {
                if ($item->getIsVirtual()) {
                    continue;
                }
                $qtyToShip = (float) $item->getQtyToShip();
                if ($qtyToShip > 0) {
                    $qtys[$item->getId()] = $qtyToShip;
                }
            }

            if ($qtys) {
                $shipment = $this->shipmentFactory->create($order, $qtys);
                $shipment->register();

                $transaction = $this->transactionFactory->create();
                $transaction->addObject($shipment);
                $transaction->addObject($shipment->getOrder());
                $transaction->save();
                $shipmentId = (int) $shipment->getEntityId();
            }
        }

        return [
            'order_id' => (int) $order->getEntityId(),
            'increment_id' => (string) $order->getIncrementId(),
            'status' => (string) $order->getStatus(),
            'state' => (string) $order->getState(),
            'grand_total' => (float) $order->getGrandTotal(),
            'subtotal' => (float) $order->getSubtotal(),
            'tax' => (float) $order->getTaxAmount(),
            'discount' => (float) $order->getDiscountAmount(),
            'invoice_id' => $invoiceId,
            'shipment_id' => $shipmentId,
        ];
    }
}
