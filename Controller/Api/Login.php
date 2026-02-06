<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Integration\Api\AdminTokenServiceInterface;
use Magento\User\Model\UserFactory;

class Login extends Action implements CsrfAwareActionInterface
{
    private JsonFactory $jsonFactory;
    private AdminTokenServiceInterface $tokenService;
    private UserFactory $userFactory;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        AdminTokenServiceInterface $tokenService,
        UserFactory $userFactory
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->tokenService = $tokenService;
        $this->userFactory = $userFactory;
    }

    public function execute()
    {
        $payload = $this->getJsonBody();
        $username = trim((string) ($payload['username'] ?? $this->getRequest()->getParam('username')));
        $password = (string) ($payload['password'] ?? $this->getRequest()->getParam('password'));

        if ($username === '' || $password === '') {
            return $this->jsonResponse([
                'message' => 'Username and password are required.',
            ], 400);
        }

        try {
            $token = $this->tokenService->createAdminAccessToken($username, $password);
        } catch (\Exception $exception) {
            return $this->jsonResponse([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $user = $this->userFactory->create()->loadByUsername($username);
        if (!$user->getId() || !(bool) $user->getIsActive()) {
            return $this->jsonResponse([
                'message' => 'User is disabled.',
            ], 403);
        }

        return $this->jsonResponse([
            'token' => $token,
            'user' => [
                'id' => (int) $user->getId(),
                'username' => (string) $user->getUsername(),
                'name' => trim((string) $user->getFirstname() . ' ' . (string) $user->getLastname()),
            ],
        ]);
    }

    private function jsonResponse(array $data, int $code = 200)
    {
        $result = $this->jsonFactory->create();
        $result->setHttpResponseCode($code);
        $result->setHeader('Cache-Control', 'no-store', true);
        $result->setData($data);
        return $result;
    }

    private function getJsonBody(): array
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
