<?php
declare(strict_types=1);

namespace Magentopos\Pos\Model\Carrier;

use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Shipping\Model\Carrier\AbstractCarrier;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Quote\Model\Quote\Address\RateResultFactory;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;

class Pickup extends AbstractCarrier implements CarrierInterface
{
    protected $_code = 'magentopos_pickup';
    protected $_isFixed = true;

    private RateResultFactory $rateResultFactory;
    private MethodFactory $rateMethodFactory;

    public function __construct(
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory $rateErrorFactory,
        \Psr\Log\LoggerInterface $logger,
        RateResultFactory $rateResultFactory,
        MethodFactory $rateMethodFactory,
        array $data = []
    ) {
        parent::__construct($scopeConfig, $rateErrorFactory, $logger, $data);
        $this->rateResultFactory = $rateResultFactory;
        $this->rateMethodFactory = $rateMethodFactory;
    }

    /**
     * @param RateRequest $request
     * @return \Magento\Shipping\Model\Rate\Result|bool
     * @throws LocalizedException
     */
    public function collectRates(RateRequest $request)
    {
        if (!$this->getConfigFlag('active')) {
            return false;
        }

        $result = $this->rateResultFactory->create();
        $method = $this->rateMethodFactory->create();
        $method->setCarrier($this->_code);
        $method->setCarrierTitle($this->getConfigData('title'));
        $method->setMethod('pickup');
        $method->setMethodTitle($this->getConfigData('name'));
        $method->setPrice(0.00);
        $method->setCost(0.00);
        $result->append($method);
        return $result;
    }

    public function getAllowedMethods()
    {
        return ['pickup' => $this->getConfigData('name')];
    }
}
