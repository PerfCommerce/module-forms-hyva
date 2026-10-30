<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\PageBuilder;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\PageBuilder\Model\Config\ContentType\AdditionalData\ProviderInterface;
use PerfCommerce\Forms\Api\Data\DeliveryMethod;
use PerfCommerce\Forms\Api\FormRepositoryInterface;

/**
 * Stage preview data of the Page Builder "PerfCommerce Form": the forms with "Title (identifier)" and a detail line
 * ("4 field(s), Email, modal").
 */
class FormOptionsProvider implements ProviderInterface
{
    /**
     * @param FormRepositoryInterface $formRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param SortOrderBuilder $sortOrderBuilder
     */
    public function __construct(
        private readonly FormRepositoryInterface $formRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder
    ) {
    }

    /**
     * Options keyed by the item name.
     *
     * @param string $itemName
     * @return array<string,array<int,array<string,string>>>
     */
    public function getData(string $itemName): array
    {
        $criteria = $this->searchCriteriaBuilder
            ->addSortOrder($this->sortOrderBuilder->setField('title')->setAscendingDirection()->create())
            ->create();
        $options = [];
        foreach ($this->formRepository->getList($criteria)->getItems() as $form) {
            $delivery = DeliveryMethod::tryFrom($form->getDeliveryMethod());
            $options[] = [
                'value' => (string) $form->getFormId(),
                'label' => sprintf('%s (%s)', $form->getTitle(), $form->getIdentifier()),
                'detail' => (string) __(
                    '%1 field(s), %2, %3%4',
                    count($form->getFields()),
                    $delivery ? __($delivery->label()) : $form->getDeliveryMethod(),
                    $form->isDisplayAsModal() ? __('modal') : __('inline'),
                    $form->isActive() ? '' : ' (' . __('disabled') . ')'
                ),
            ];
        }

        return [$itemName => $options];
    }
}
