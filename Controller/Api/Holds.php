<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api;

use Magentopos\Pos\Model\HoldCartService;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Integration\Model\Oauth\TokenFactory;

class Holds extends AbstractApi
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

        $limit = (int) $this->getRequest()->getParam('limit', 20);
        if ($limit < 1 || $limit > 100) {
            $limit = 20;
        }

        $holds = $this->holdCartService->listHolds($limit);

        return $this->jsonResponse([
            'count' => count($holds),
            'items' => $holds,
        ]);
    }
}
