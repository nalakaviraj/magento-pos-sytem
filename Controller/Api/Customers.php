<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api;

use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Integration\Model\Oauth\TokenFactory;

class Customers extends AbstractApi
{
    private CollectionFactory $collectionFactory;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        TokenFactory $tokenFactory,
        CollectionFactory $collectionFactory
    ) {
        parent::__construct($context, $jsonFactory, $tokenFactory);
        $this->collectionFactory = $collectionFactory;
    }

    public function execute()
    {
        if (!$this->authenticate()) {
            return $this->unauthorized();
        }

        $query = trim((string) $this->getRequest()->getParam('q', ''));
        $limit = (int) $this->getRequest()->getParam('limit', 20);
        if ($limit < 1 || $limit > 100) {
            $limit = 20;
        }

        $collection = $this->collectionFactory->create();
        $collection->addNameToSelect();
        $collection->addAttributeToSelect('email');
        $collection->setPageSize($limit);

        if ($query !== '') {
            $like = '%' . $query . '%';
            $collection->addAttributeToFilter([
                ['attribute' => 'email', 'like' => $like],
                ['attribute' => 'firstname', 'like' => $like],
                ['attribute' => 'lastname', 'like' => $like],
            ]);
        }

        $items = [];
        foreach ($collection as $customer) {
            $items[] = [
                'id' => (int) $customer->getId(),
                'name' => trim((string) $customer->getFirstname() . ' ' . (string) $customer->getLastname()),
                'email' => (string) $customer->getEmail(),
            ];
        }

        return $this->jsonResponse([
            'query' => $query,
            'count' => count($items),
            'items' => $items,
        ]);
    }
}
