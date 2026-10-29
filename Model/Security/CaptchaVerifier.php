<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Security;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\ValidationConfigResolverInterface;
use Magento\ReCaptchaValidationApi\Api\ValidatorInterface;
use Magento\Store\Model\ScopeInterface;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Model\Config;
use PerfCommerce\Forms\Model\Source\CaptchaType;
use Psr\Log\LoggerInterface;

/**
 * reCAPTCHA v3 for forms, on Magento's reCAPTCHA modules (form key "perfcommerce_forms").
 *
 * The ReCaptcha services are generated proxies (di.xml), only instantiated after the module check, so Forms keeps
 * working when Magento_ReCaptcha* is disabled.
 */
class CaptchaVerifier
{
    public const TOKEN_FIELD = 'g-recaptcha-response';
    public const ACTION = 'perfcommerce_forms';

    private const XML_PATH_TYPE = 'recaptcha_frontend/type_for/' . Config::RECAPTCHA_KEY;
    private const XML_PATH_SITE_KEY = 'recaptcha_frontend/type_recaptcha_v3/public_key';

    /**
     * @param ModuleManager $moduleManager
     * @param ScopeConfigInterface $scopeConfig
     * @param IsCaptchaEnabledInterface $isCaptchaEnabled
     * @param ValidationConfigResolverInterface $validationConfigResolver
     * @param ValidatorInterface $validator
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ModuleManager $moduleManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly IsCaptchaEnabledInterface $isCaptchaEnabled,
        private readonly ValidationConfigResolverInterface $validationConfigResolver,
        private readonly ValidatorInterface $validator,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Whether the form is protected: reCAPTCHA v3 enabled for PerfCommerce Forms (with keys) and on for the form.
     *
     * @param FormInterface $form
     * @param int $storeId
     * @return bool
     */
    public function isEnabledFor(FormInterface $form, int $storeId): bool
    {
        if (!$form->isRecaptchaEnabled() || !$this->moduleManager->isEnabled('Magento_ReCaptchaUi')) {
            return false;
        }
        $type = $this->scopeConfig->getValue(self::XML_PATH_TYPE, ScopeInterface::SCOPE_STORE, $storeId);

        return $type === CaptchaType::RECAPTCHA_V3
            && $this->isCaptchaEnabled->isCaptchaEnabledFor(Config::RECAPTCHA_KEY);
    }

    /**
     * Public v3 site key for the browser ('' when not configured).
     *
     * @param int $storeId
     * @return string
     */
    public function getSiteKey(int $storeId): string
    {
        return trim((string) $this->scopeConfig->getValue(
            self::XML_PATH_SITE_KEY,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));
    }

    /**
     * Verify a token with Google (score threshold from the reCAPTCHA v3 settings). Failures are logged.
     *
     * @param string $token
     * @return bool
     */
    public function verify(string $token): bool
    {
        if ($token === '') {
            return false;
        }
        try {
            $result = $this->validator->isValid($token, $this->validationConfigResolver->get(Config::RECAPTCHA_KEY));
        } catch (\Exception $e) {
            $this->logger->error('PerfCommerce_Forms: reCAPTCHA validation failed: ' . $e->getMessage());
            return false;
        }
        if (!$result->isValid()) {
            $this->logger->info('PerfCommerce_Forms: reCAPTCHA rejected a submission', [
                'errors' => array_keys($result->getErrors()),
            ]);
        }

        return $result->isValid();
    }
}
