<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

use Magento\Framework\Exception\NoSuchEntityException;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\FormRepositoryInterface;

/**
 * The form a storefront request asks for: by identifier (store-aware), by ID, or declared in code ("code-…"); active
 * and visible in the store view.
 *
 * One place for the visibility rules, used by the block, the pform endpoint and the submit endpoint.
 */
class FormResolver
{
    /**
     * @param FormRepositoryInterface $formRepository
     * @param CodeFormPool $codeFormPool
     */
    public function __construct(
        private readonly FormRepositoryInterface $formRepository,
        private readonly CodeFormPool $codeFormPool
    ) {
    }

    /**
     * Active form visible in the store view, or null.
     *
     * @param string|int $identifierOrId A numeric value is an ID
     * @param int $storeId
     * @return FormInterface|null
     */
    public function resolve(string|int $identifierOrId, int $storeId): ?FormInterface
    {
        $value = is_int($identifierOrId) ? (string) $identifierOrId : strtolower(trim($identifierOrId));
        if ($value === '' || $value === '0') {
            return null;
        }
        if ($this->codeFormPool->isCodeIdentifier($value)) {
            $form = $this->codeFormPool->get($value);
            return $form !== null && $form->isActive() && array_intersect($form->getStoreIds(), [0, $storeId])
                ? $form
                : null;
        }
        try {
            if (!ctype_digit($value)) {
                return $this->formRepository->getByIdentifier($value, $storeId);
            }
            $form = $this->formRepository->getById((int) $value);
        } catch (NoSuchEntityException) {
            return null;
        }

        return $form->isActive() && array_intersect($form->getStoreIds(), [0, $storeId]) ? $form : null;
    }
}
