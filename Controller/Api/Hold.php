<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api;

use Magentopos\Pos\Model\HoldCartService;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Integration\Model\Oauth\TokenFactory;

class Hold extends AbstractApi
{
    private HoldCartService $holdCartService;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        TokenFactory $tokenFactory,
        HoldCartService $holdCartService
    ) {
        parent::__construct($context, $jsonFactory, $tokenFactory);
        $this->holdCartService = $holdCartService;
    }

    public function execute()
    {
        if (!$this->authenticate()) {
            return $this->unauthorized();
        }

        $payload = $this->getJsonBody();
        if (empty($payload['items']) || !is_array($payload['items'])) {
            return $this->jsonResponse([
                'message' => 'Items are required to hold a cart.',
            ], 400);
        }

        try {
            $result = $this->holdCartService->createHold($payload, $this->getAdminUserId());
        } catch (LocalizedException $exception) {
            return $this->jsonResponse([
                'message' => $exception->getMessage(),
            ], 400);
        } catch (\Exception $exception) {
            return $this->jsonResponse([
                'message' => 'Unable to hold the cart.',
            ], 500);
        }

        return $this->jsonResponse($result, 201);
    }
}
