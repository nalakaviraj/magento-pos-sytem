<?php
declare(strict_types=1);

namespace Magentopos\Pos\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

class QuoteBuilder
{
    private const DEFAULT_SHIPPING = 'magentopos_pickup_pickup';

    private QuoteFactory $quoteFactory;
    private ProductRepositoryInterface $productRepository;
    private StoreManagerInterface $storeManager;
    private CustomerRepositoryInterface $customerRepository;
    private ScopeConfigInterface $scopeConfig;

    public function __construct(
        QuoteFactory $quoteFactory,
        ProductRepositoryInterface $productRepository,
        StoreManagerInterface $storeManager,
        CustomerRepositoryInterface $customerRepository,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->quoteFactory = $quoteFactory;
        $this->productRepository = $productRepository;
        $this->storeManager = $storeManager;
        $this->customerRepository = $customerRepository;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @param array $payload
     * @return Quote
     * @throws LocalizedException
     */
    public function build(array $payload): Quote
    {
        $items = $payload['items'] ?? [];
        if (!is_array($items) || count($items) === 0) {
            throw new LocalizedException(__('No items provided.'));
        }

        $storeId = (int) ($payload['store_id'] ?? $this->storeManager->getStore()->getId());
        $quote = $this->quoteFactory->create();
        $quote->setStoreId($storeId);
        $quote->setIsActive(true);

        $customerData = $this->applyCustomer($quote, $payload);

        foreach ($items as $item) {
            $sku = trim((string) ($item['sku'] ?? ''));
            if ($sku === '') {
                continue;
            }
            $qty = (float) ($item['qty'] ?? 1);
            if ($qty < 1) {
                $qty = 1;
            }
            $product = $this->productRepository->get($sku, false, $storeId, true);
            $quote->addProduct($product, $qty);
        }

        if (!$quote->getItemsCount()) {
            throw new LocalizedException(__('Unable to add items to the cart.'));
        }

        $shippingMethod = (string) ($payload['shipping_method'] ?? self::DEFAULT_SHIPPING);

        $storeAddress = $this->getStoreAddressData($storeId, $customerData);
        $quote->getBillingAddress()->addData($storeAddress);
        $shippingAddress = $quote->getShippingAddress();
        $shippingAddress->addData($storeAddress);
        $shippingAddress->setCollectShippingRates(true);
        $shippingAddress->collectShippingRates();
        $shippingAddress->setShippingMethod($shippingMethod);

        $paymentMethod = (string) ($payload['payment_method'] ?? 'pos_cash');
        $payment = $quote->getPayment();
        $payment->setMethod($paymentMethod);
        $payment->importData(['method' => $paymentMethod]);

        if (!empty($payload['tenders'])) {
            $payment->setAdditionalInformation('tenders', $payload['tenders']);
        }
        if (!empty($payload['note'])) {
            $quote->setCustomerNote((string) $payload['note']);
        }
        if (!empty($payload['coupon_code'])) {
            $quote->setCouponCode((string) $payload['coupon_code']);
        }

        $quote->collectTotals();

        return $quote;
    }

    private function applyCustomer(Quote $quote, array $payload): array
    {
        $customerId = (int) ($payload['customer_id'] ?? 0);
        if ($customerId > 0) {
            $customer = $this->customerRepository->getById($customerId);
            $quote->assignCustomer($customer);
            return [
                'firstname' => (string) $customer->getFirstname(),
                'lastname' => (string) $customer->getLastname(),
                'email' => (string) $customer->getEmail(),
            ];
        }

        $email = trim((string) ($payload['customer_email'] ?? ''));
        if ($email === '') {
            $email = 'pos-guest-' . time() . '@example.com';
        }
        $firstname = trim((string) ($payload['customer_firstname'] ?? 'POS'));
        $lastname = trim((string) ($payload['customer_lastname'] ?? 'Guest'));

        $quote->setCustomerIsGuest(true);
        $quote->setCustomerEmail($email);
        $quote->setCustomerFirstname($firstname);
        $quote->setCustomerLastname($lastname);

        return [
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $email,
        ];
    }

    private function getStoreAddressData(int $storeId, array $customerData): array
    {
        $store = $this->storeManager->getStore($storeId);
        $street1 = (string) $this->scopeConfig->getValue(
            'general/store_information/street_line1',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $street2 = (string) $this->scopeConfig->getValue(
            'general/store_information/street_line2',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $street = array_values(array_filter([$street1, $street2]));
        if (!$street) {
            $street = ['Store Pickup'];
        }

        $city = (string) $this->scopeConfig->getValue(
            'general/store_information/city',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $postcode = (string) $this->scopeConfig->getValue(
            'general/store_information/postcode',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $countryId = (string) $this->scopeConfig->getValue(
            'general/store_information/country_id',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $region = (string) $this->scopeConfig->getValue(
            'general/store_information/region',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $regionId = (int) $this->scopeConfig->getValue(
            'general/store_information/region_id',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $telephone = (string) $this->scopeConfig->getValue(
            'general/store_information/phone',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        if ($city === '') {
            $city = 'Store';
        }
        if ($postcode === '') {
            $postcode = '00000';
        }
        if ($countryId === '') {
            $countryId = (string) $store->getConfig('general/country/default') ?: 'US';
        }
        if ($telephone === '') {
            $telephone = '0000000000';
        }

        return [
            'firstname' => $customerData['firstname'] ?? 'POS',
            'lastname' => $customerData['lastname'] ?? 'Customer',
            'company' => (string) $store->getName(),
            'street' => $street,
            'city' => $city,
            'postcode' => $postcode,
            'country_id' => $countryId,
            'telephone' => $telephone,
            'region' => $region,
            'region_id' => $regionId ?: null,
            'email' => $customerData['email'] ?? 'pos@example.com',
        ];
    }
}
