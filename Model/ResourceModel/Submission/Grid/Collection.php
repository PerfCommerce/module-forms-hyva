<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\ResourceModel\Submission\Grid;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

/**
 * Admin grid (and CSV export) collection: adds "payload_text", the submitted values as "Label: value" lines,
 * because the export doesn't run the grid's column renderers. Main table and resource model are set in di.xml.
 */
class Collection extends SearchResult
{
    public const PAYLOAD_TEXT = 'payload_text';

    /**
     * Newest first unless the grid sorts otherwise (served by the created_at index).
     *
     * @return $this
     */
    protected function _initSelect()
    {
        parent::_initSelect();
        $this->setOrder('created_at', self::SORT_ORDER_DESC);

        return $this;
    }

    /**
     * @inheritDoc
     */
    protected function _afterLoad()
    {
        foreach ($this->getItems() as $item) {
            $item->setData(self::PAYLOAD_TEXT, $this->payloadText((string) $item->getData('payload')));
        }

        return parent::_afterLoad();
    }

    /**
     * "Label: value" lines of a payload (raw values; the grid escapes them, the CSV quotes them).
     *
     * @param string $json
     * @return string
     */
    private function payloadText(string $json): string
    {
        try {
            $entries = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return '';
        }
        $lines = [];
        foreach (is_array($entries) ? $entries : [] as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $value = $entry['value'] ?? '';
            $value = is_array($value) ? implode(', ', $value) : (string) $value;
            if ($value !== '') {
                $lines[] = ($entry['label'] ?? $entry['name'] ?? '') . ': ' . str_replace("\n", ' ', $value);
            }
        }

        return implode("\n", $lines);
    }
}
