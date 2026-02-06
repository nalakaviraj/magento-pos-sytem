<?php
declare(strict_types=1);

namespace Magentopos\Pos\Model\Payment;

use Magento\Payment\Model\Method\AbstractMethod;

abstract class AbstractPosMethod extends AbstractMethod
{
    protected $_isOffline = true;
    protected $_canAuthorize = true;
    protected $_canCapture = true;
    protected $_canRefund = true;
    protected $_canRefundInvoicePartial = true;
    protected $_canUseCheckout = false;
    protected $_canUseInternal = true;
}
