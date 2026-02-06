<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api;

use Magentopos\Pos\Model\HoldCartService;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Integration\Model\Oauth\TokenFactory;

class Resume extends AbstractApi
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
        $holdId = (int) ($payload['hold_id'] ?? $this->getRequest()->getParam('hold_id'));
        if ($holdId <= 0) {
            return $this->jsonResponse([
                'message' => 'Hold ID is required.',
            ], 400);
        }

        try {
            $result = $this->holdCartService->resumeHold($holdId);
        } catch (LocalizedException $exception) {
            return $this->jsonResponse([
                'message' => $exception->getMessage(),
            ], 404);
        } catch (\Exception $exception) {
            return $this->jsonResponse([
                'message' => 'Unable to resume the cart.',
            ], 500);
        }

        return $this->jsonResponse($result);
    }
}
