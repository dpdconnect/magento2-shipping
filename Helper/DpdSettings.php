<?php

namespace DpdConnect\Shipping\Helper;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;

class DpdSettings extends AbstractHelper
{
    /**
     * @var WriterInterface
     */
    private $configWriter;

    /**
     * @var TypeListInterface
     */
    private $cacheTypeList;

    public function __construct(
        Context $context,
        WriterInterface $configWriter,
        TypeListInterface $cacheTypeList
    ) {
        parent::__construct($context);
        $this->configWriter = $configWriter;
        $this->cacheTypeList = $cacheTypeList;
    }

    const ACCOUNT_USERNAME = 'dpdshipping/account_settings/username';
    const ACCOUNT_PASSWORD = 'dpdshipping/account_settings/password';
    const ACCOUNT_DEPOT = 'dpdshipping/account_settings/depot';
    const ACCOUNT_PRINT_FORMAT = 'dpdshipping/account_settings/print_format';

    const SHIPPING_ORIGIN_NAME1 = 'dpdshipping/shipping_origin/name1';
    const SHIPPING_ORIGIN_STREET = 'dpdshipping/shipping_origin/street';
    const SHIPPING_ORIGIN_HOUSE_NUMBER = 'dpdshipping/shipping_origin/house_number';
    const SHIPPING_ORIGIN_ZIP_CODE = 'dpdshipping/shipping_origin/zip_code';
    const SHIPPING_ORIGIN_CITY = 'dpdshipping/shipping_origin/city';
    const SHIPPING_ORIGIN_COUNTRY = 'dpdshipping/shipping_origin/country';

    const STORE_INFORMATION_NAME = 'dpdshipping/store_information/name';
    const STORE_INFORMATION_STREET = 'dpdshipping/store_information/street';
    const STORE_INFORMATION_HOUSE_NUMBER = 'dpdshipping/store_information/house_number';
    const STORE_INFORMATION_ZIP_CODE = 'dpdshipping/store_information/zip_code';
    const STORE_INFORMATION_CITY = 'dpdshipping/store_information/city';
    const STORE_INFORMATION_COUNTRY = 'dpdshipping/store_information/country';
    const STORE_INFORMATION_PHONE = 'dpdshipping/store_information/phone';
    const STORE_INFORMATION_EMAIL = 'dpdshipping/store_information/email';
    const STORE_INFORMATION_VAT_NUMBER = 'dpdshipping/store_information/vat_number';
    const STORE_INFORMATION_EORI = 'dpdshipping/store_information/eori';
    const STORE_INFORMATION_SPRN = 'dpdshipping/store_information/sprn';
    const STORE_INFORMATION_CUSTOMS_TERMS = 'dpdshipping/store_information/customs_terms';

    const ADVANCED_SEND_CONFIRM_EMAIL = 'dpdshipping/advanced/send_confirm_email';
    const ADVANCED_INCLUDE_RETURN_LABEL = 'dpdshipping/advanced/include_return_label';
    const ADVANCED_EMAIL_RETURN_LABEL = 'dpdshipping/advanced/email_return_label';
    const ADVANCED_EMAIL_RETURN_LABEL_TEMPLATE = 'dpdshipping/advanced/email_return_label_template';
    const ADVANCED_PICQER_MODE = 'dpdshipping/advanced/picqer_mode';
    const ADVANCED_SAVE_LABEL_FILE = 'dpdshipping/advanced/save_label_file';
    const ADVANCED_LABEL_PATH = 'dpdshipping/advanced/label_path';
    const ADVANCED_PRINT_PHONE_NUMBER = 'dpdshipping/advanced/print_phone_number';
    const ADVANCED_PRINT_ORDER_ID = 'dpdshipping/advanced/print_order_id';
    const ADVANCED_CUSTOMS_CONTENT_TYPE = 'dpdshipping/advanced/customs_content_type';
    const ADVANCED_DEFAULT_PACKAGE_TYPE = 'dpdshipping/advanced/default_package_type';

    const PRODUCT_ATTRIBUTE_HS_CODE = 'dpdshipping/product_attribute/hs_code';
    const PRODUCT_ATTRIBUTE_LENGTH = 'dpdshipping/product_attribute/product_length';
    const PRODUCT_ATTRIBUTE_WIDTH = 'dpdshipping/product_attribute/product_width';
    const PRODUCT_ATTRIBUTE_HEIGHT = 'dpdshipping/product_attribute/product_height';
    const PRODUCT_ATTRIBUTE_DEPTH = 'dpdshipping/product_attribute/product_depth';

    const API_ENDPOINT = 'dpdshipping/api/endpoint';
    const API_ASYNC_ENABLED = 'dpdshipping/api/async_enabled';
    const API_ASYNC_THRESHOLD = 'dpdshipping/api/async_threshold';
    const API_CALLBACK_TOKEN = 'dpdshipping/api/callback_token';

    const PARCELSHOP_MAPS_USE_DPD_KEY = 'carriers/dpdpickup/use_dpd_maps_key';
    const PARCELSHOP_MAPS_CLIENT_KEY = 'carriers/dpdpickup/google_maps_api_client';
    const PARCELSHOP_MAPS_WIDTH = 'carriers/dpdpickup/map_width';
    const PARCELSHOP_MAPS_HEIGHT = 'carriers/dpdpickup/map_height';
    const PARCELSHOP_MAPS_SHOPS = 'carriers/dpdpickup/map_max_shops';

    const CARRIER_DPD_CUSTOMER_PRODUCTS = 'carriers/dpd/customer_products';

    /**
     * @param string $path
     * @param string|null $scopeCode
     * @param string $scopeType
     * @return string|null
     */
    protected function getConfigValue(
        string $path,
        ?string $scopeCode = null,
        string $scopeType = 'store'
    ): ?string
    {
        return $this->scopeConfig->getValue(
            $path,
            $scopeType,
            $scopeCode
        );
    }

    /**
     * @param string|null $scopeCode
     * @param string $scopeType
     * @return string|null
     */
    public function getDefaultPackageType(
        ?string $scopeCode = null,
        string $scopeType = 'store'
    ): ?string
    {
        return $this->getConfigValue(self::ADVANCED_DEFAULT_PACKAGE_TYPE, $scopeCode, $scopeType);
    }

    /**
     * @param $path
     * @param $scopeType
     * @param $scopeCode
     * @return mixed
     */
    public function getValue($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return $this->scopeConfig->getValue($path, $scopeType, $scopeCode);
    }

    /**
     * @param $path
     * @param $scopeType
     * @param $scopeCode
     * @return mixed
     */
    public function isSetFlag($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag($path, $scopeType, $scopeCode);
    }

    /**
     * Get carrier title based on Carrier Code
     *
     * @param string $carrierCode
     * @param string $scopeType
     * @param null $scopeCode
     * @return string
     */
    public function getCarrierTitle($carrierCode, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return $this->scopeConfig->getValue('carriers/' . $carrierCode . '/title', $scopeType, $scopeCode);
    }

    /**
     * Shared secret embedded in the async callback URL we hand to DPD.
     *
     * Only call this from the sending side (building the callback URL). It
     * creates the secret on first use, so calling it from the callback itself
     * would let an anonymous request rotate the secret.
     *
     * @return string
     */
    public function getCallbackToken(): string
    {
        $token = $this->getValue(self::API_CALLBACK_TOKEN);
        if (empty($token)) {
            $token = bin2hex(random_bytes(32));
            $this->configWriter->save(self::API_CALLBACK_TOKEN, $token);
            $this->cacheTypeList->cleanType('config');
        }

        return $token;
    }

    /**
     * Read-only lookup of the stored callback token, used to verify an
     * incoming callback. Never generates one: an empty result must mean the
     * callback is rejected, not that a secret gets created on the spot.
     *
     * @return string|null
     */
    public function getStoredCallbackToken(): ?string
    {
        return $this->getValue(self::API_CALLBACK_TOKEN);
    }

    /**
     * @return mixed
     */
    public function getDpdCarrierCustomerProductSettings()
    {
        $settings = $this->getValue(self::CARRIER_DPD_CUSTOMER_PRODUCTS);
        if (null === $settings) {
            return [];
        }

        return json_decode($settings, true);
    }
}
