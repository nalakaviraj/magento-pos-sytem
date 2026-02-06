<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Integration\Model\Oauth\TokenFactory;

abstract class AbstractApi extends Action implements CsrfAwareActionInterface
{
    protected JsonFactory $jsonFactory;
    private TokenFactory $tokenFactory;
    private ?int $adminUserId = null;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        TokenFactory $tokenFactory
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->tokenFactory = $tokenFactory;
    }

    protected function authenticate(): bool
    {
        $token = '';
        $authHeader = (string) $this->getRequest()->getHeader('Authorization');
        if (stripos($authHeader, 'Bearer ') === 0) {
            $token = trim(substr($authHeader, 7));
        }
        if ($token === '') {
            $token = trim((string) $this->getRequest()->getParam('token', ''));
        }
        if ($token === '') {
            return false;
        }

        $tokenModel = $this->tokenFactory->create()->loadByToken($token);
        if (!$tokenModel->getId() || (int) $tokenModel->getRevoked() === 1) {
            return false;
        }

        $adminId = (int) $tokenModel->getAdminId();
        if ($adminId <= 0) {
            return false;
        }

        $this->adminUserId = $adminId;
        return true;
    }

    protected function getAdminUserId(): ?int
    {
        return $this->adminUserId;
    }

    protected function jsonResponse(array $data, int $code = 200)
    {
        $result = $this->jsonFactory->create();
        $result->setHttpResponseCode($code);
        $result->setHeader('Cache-Control', 'no-store', true);
        $result->setData($data);
        return $result;
    }

    protected function unauthorized()
    {
        return $this->jsonResponse([
            'message' => 'Unauthorized',
        ], 401);
    }

    protected function getJsonBody(): array
    {
        $raw = (string) $this->getRequest()->getContent();
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }
}
