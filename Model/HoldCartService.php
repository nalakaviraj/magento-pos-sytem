<?php
declare(strict_types=1);

namespace Magentopos\Pos\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory as QuoteCollectionFactory;

class HoldCartService
{
    private const HOLD_PREFIX = 'POS-HOLD-';
    private const NOTE_PREFIX = 'POS_HOLD:';

    private QuoteBuilder $quoteBuilder;
    private CartRepositoryInterface $quoteRepository;
    private QuoteCollectionFactory $quoteCollectionFactory;

    public function __construct(
        QuoteBuilder $quoteBuilder,
        CartRepositoryInterface $quoteRepository,
        QuoteCollectionFactory $quoteCollectionFactory
    ) {
        $this->quoteBuilder = $quoteBuilder;
        $this->quoteRepository = $quoteRepository;
        $this->quoteCollectionFactory = $quoteCollectionFactory;
    }

    /**
     * @param array $payload
     * @param int|null $adminUserId
     * @return array
     * @throws LocalizedException
     */
    public function createHold(array $payload, ?int $adminUserId = null): array
    {
        $label = trim((string) ($payload['label'] ?? ''));
        if ($label === '') {
            $label = 'Hold ' . date('H:i');
        }

        $quote = $this->quoteBuilder->build($payload);
        $quote->setReservedOrderId(self::HOLD_PREFIX . date('YmdHis') . '-' . random_int(100, 999));
        $quote->setCustomerNote(self::NOTE_PREFIX . $label);
        $quote->setIsActive(true);

        if ($adminUserId) {
            $quote->setRemoteIp('admin:' . $adminUserId);
        }

        $this->quoteRepository->save($quote);

        return [
            'hold_id' => (int) $quote->getId(),
            'label' => $label,
            'subtotal' => (float) $quote->getSubtotal(),
            'grand_total' => (float) $quote->getGrandTotal(),
            'items_count' => (int) $quote->getItemsCount(),
            'updated_at' => (string) $quote->getUpdatedAt(),
        ];
    }

    /**
     * @param int $limit
     * @return array
     */
    public function listHolds(int $limit = 20): array
    {
        $collection = $this->quoteCollectionFactory->create();
        $collection->addFieldToFilter('is_active', 1);
        $collection->addFieldToFilter('reserved_order_id', ['like' => self::HOLD_PREFIX . '%']);
        $collection->setOrder('updated_at', 'desc');
        $collection->setPageSize($limit);

        $holds = [];
        foreach ($collection as $quote) {
            $label = $this->extractLabel((string) $quote->getCustomerNote());
            $holds[] = [
                'hold_id' => (int) $quote->getId(),
                'label' => $label,
                'subtotal' => (float) $quote->getSubtotal(),
                'grand_total' => (float) $quote->getGrandTotal(),
                'items_count' => (int) $quote->getItemsCount(),
                'updated_at' => (string) $quote->getUpdatedAt(),
            ];
        }

        return $holds;
    }

    /**
     * @param int $holdId
     * @return array
     * @throws LocalizedException
     */
    public function resumeHold(int $holdId): array
    {
        $quote = $this->quoteRepository->get($holdId);
        if (strpos((string) $quote->getReservedOrderId(), self::HOLD_PREFIX) !== 0) {
            throw new LocalizedException(__('Hold not found.'));
        }

        $items = [];
        foreach ($quote->getAllVisibleItems() as $item) {
            $items[] = [
                'sku' => (string) $item->getSku(),
                'name' => (string) $item->getName(),
                'qty' => (float) $item->getQty(),
                'price' => (float) $item->getPrice(),
            ];
        }

        $label = $this->extractLabel((string) $quote->getCustomerNote());
        $quote->setIsActive(false);
        $quote->setCustomerNote('POS_HOLD_RESUMED:' . $label);
        $this->quoteRepository->save($quote);

        return [
            'hold_id' => (int) $quote->getId(),
            'label' => $label,
            'items' => $items,
            'customer_id' => (int) $quote->getCustomerId(),
            'customer_email' => (string) $quote->getCustomerEmail(),
            'subtotal' => (float) $quote->getSubtotal(),
            'grand_total' => (float) $quote->getGrandTotal(),
        ];
    }

    private function extractLabel(string $note): string
    {
        if (strpos($note, self::NOTE_PREFIX) === 0) {
            return trim(substr($note, strlen(self::NOTE_PREFIX)));
        }
        return $note;
    }
}
