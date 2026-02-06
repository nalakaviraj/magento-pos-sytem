<?php
declare(strict_types=1);

namespace Magentopos\Pos\Controller\Api;

use Magento\Catalog\Helper\Image;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Integration\Model\Oauth\TokenFactory;

class Products extends AbstractApi
{
    private CollectionFactory $collectionFactory;
    private Image $imageHelper;
    private EavConfig $eavConfig;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        TokenFactory $tokenFactory,
        CollectionFactory $collectionFactory,
        Image $imageHelper,
        EavConfig $eavConfig
    ) {
        parent::__construct($context, $jsonFactory, $tokenFactory);
        $this->collectionFactory = $collectionFactory;
        $this->imageHelper = $imageHelper;
        $this->eavConfig = $eavConfig;
    }

    public function execute()
    {
        if (!$this->authenticate()) {
            return $this->unauthorized();
        }

        $request = $this->getRequest();
        $query = trim((string) $request->getParam('q', ''));
        $page = (int) $request->getParam('page', 1);
        $limit = (int) $request->getParam('limit', 24);

        if ($page < 1) {
            $page = 1;
        }
        if ($limit < 1 || $limit > 200) {
            $limit = 24;
        }

        $collection = $this->collectionFactory->create();
        $collection->addAttributeToSelect(['name', 'price', 'small_image', 'sku']);
        $collection->addAttributeToFilter('status', Status::STATUS_ENABLED);
        $collection->addAttributeToFilter('visibility', ['in' => [
            Visibility::VISIBILITY_IN_CATALOG,
            Visibility::VISIBILITY_BOTH,
        ]]);

        if ($query !== '') {
            $like = '%' . $query . '%';
            $filters = [
                ['attribute' => 'sku', 'like' => $like],
                ['attribute' => 'name', 'like' => $like],
            ];
            $barcodeAttribute = $this->eavConfig->getAttribute('catalog_product', 'barcode');
            if ($barcodeAttribute && $barcodeAttribute->getId()) {
                $filters[] = ['attribute' => 'barcode', 'like' => $like];
            }
            $collection->addAttributeToFilter($filters);
        }

        $collection->setPageSize($limit);
        $collection->setCurPage($page);

        $items = [];
        foreach ($collection as $product) {
            $items[] = [
                'id' => (int) $product->getId(),
                'sku' => (string) $product->getSku(),
                'name' => (string) $product->getName(),
                'price' => (float) $product->getPrice(),
                'final_price' => (float) $product->getFinalPrice(),
                'image' => $this->imageHelper
                    ->init($product, 'product_small_image')
                    ->getUrl(),
            ];
        }

        return $this->jsonResponse([
            'query' => $query,
            'page' => $page,
            'limit' => $limit,
            'count' => count($items),
            'items' => $items,
        ]);
    }
}
