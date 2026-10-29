<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Source;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Data\OptionSourceInterface;
use PerfCommerce\Forms\Api\FormRepositoryInterface;

/**
 * Stored forms for the widget and the Page Builder content type: "Title (identifier)".
 */
class FormOptions implements OptionSourceInterface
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
     * Options for a select.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $criteria = $this->searchCriteriaBuilder
            ->addSortOrder($this->sortOrderBuilder->setField('title')->setAscendingDirection()->create())
            ->create();
        $options = [];
        foreach ($this->formRepository->getList($criteria)->getItems() as $form) {
            $options[] = [
                'value' => (string) $form->getFormId(),
                'label' => sprintf('%s (%s)', $form->getTitle(), $form->getIdentifier()),
            ];
        }

        return $options;
    }
}
