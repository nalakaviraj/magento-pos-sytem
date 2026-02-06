<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api;

use Magentopos\Pos\Model\OrderCreator;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Integration\Model\Oauth\TokenFactory;
use Magento\Framework\Exception\LocalizedException;

class Order extends AbstractApi
{
    private OrderCreator $orderCreator;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        TokenFactory $tokenFactory,
        OrderCreator $orderCreator
    ) {
        parent::__construct($context, $jsonFactory, $tokenFactory);
        $this->orderCreator = $orderCreator;
    }

    public function execute()
    {
        if (!$this->authenticate()) {
            return $this->unauthorized();
        }

        $payload = $this->getJsonBody();
        if (empty($payload['items']) || !is_array($payload['items'])) {
            return $this->jsonResponse([
                'message' => 'Items are required to place an order.',
            ], 400);
        }

        try {
            $result = $this->orderCreator->create($payload, $this->getAdminUserId());
        } catch (LocalizedException $exception) {
            return $this->jsonResponse([
                'message' => $exception->getMessage(),
            ], 400);
        } catch (\Exception $exception) {
            return $this->jsonResponse([
                'message' => 'Unable to create the order.',
            ], 500);
        }

        return $this->jsonResponse($result, 201);
    }
}
