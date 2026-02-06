<?php
declare(strict_types=1);

namespace Magentopos\Pos\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

class Pos extends Template
{
    private StoreManagerInterface $storeManager;
    private UrlInterface $urlBuilder;

    public function __construct(
        Template\Context $context,
        StoreManagerInterface $storeManager,
        UrlInterface $urlBuilder,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->storeManager = $storeManager;
        $this->urlBuilder = $urlBuilder;
    }

    public function getProductsUrl(): string
    {
        return $this->urlBuilder->getUrl('pos/api/products');
    }

    public function getApiBaseUrl(): string
    {
        return $this->urlBuilder->getUrl('pos/api');
    }

    public function getLoginUrl(): string
    {
        return $this->urlBuilder->getUrl('pos/api/login');
    }

    public function getStoreName(): string
    {
        return (string) $this->storeManager->getStore()->getName();
    }

    public function getCurrencyCode(): string
    {
        return (string) $this->storeManager->getStore()->getCurrentCurrencyCode();
    }
}
