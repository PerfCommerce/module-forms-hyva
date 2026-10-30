<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

use Magento\Framework\App\State as AppState;
use Psr\Log\LoggerInterface;

/**
 * Forms declared in code (DECISIONS D14), registered in di.xml:
 *
 *     <type name="PerfCommerce\Forms\Model\Form\CodeFormPool">
 *         <arguments>
 *             <argument name="forms" xsi:type="array">
 *                 <item name="code-callback" xsi:type="array"> …settings… </item>
 *
 * The definition must be readable by the submit endpoint, so forms can't be declared only in a template or layout
 * argument. An invalid declaration throws in developer mode; otherwise it is logged and the form doesn't exist.
 */
class CodeFormPool
{
    /**
     * Built forms by identifier (null = invalid).
     *
     * @var array<string, CodeForm|null>
     */
    private array $built = [];

    /**
     * @param CodeFormBuilder $builder
     * @param AppState $appState
     * @param LoggerInterface $logger
     * @param array<string,array<string,mixed>> $forms Identifier ("code-…") => settings
     */
    public function __construct(
        private readonly CodeFormBuilder $builder,
        private readonly AppState $appState,
        private readonly LoggerInterface $logger,
        private readonly array $forms = []
    ) {
    }

    /**
     * Whether an identifier belongs to the forms declared in code.
     *
     * @param string $identifier
     * @return bool
     */
    public function isCodeIdentifier(string $identifier): bool
    {
        return str_starts_with($identifier, CodeForm::IDENTIFIER_PREFIX);
    }

    /**
     * The declared form, or null when it isn't declared (or the declaration is invalid outside developer mode).
     *
     * @param string $identifier
     * @return CodeForm|null
     * @throws \InvalidArgumentException In developer mode, for an invalid declaration.
     */
    public function get(string $identifier): ?CodeForm
    {
        $identifier = strtolower(trim($identifier));
        if (!isset($this->forms[$identifier])) {
            return null;
        }
        if (!array_key_exists($identifier, $this->built)) {
            try {
                $this->built[$identifier] = $this->builder->build($identifier, $this->forms[$identifier]);
            } catch (\InvalidArgumentException $e) {
                if ($this->appState->getMode() === AppState::MODE_DEVELOPER) {
                    throw $e;
                }
                $this->logger->error('PerfCommerce_Forms: ' . $e->getMessage());
                $this->built[$identifier] = null;
            }
        }

        return $this->built[$identifier];
    }

    /**
     * Identifiers of the declared forms.
     *
     * @return string[]
     */
    public function getIdentifiers(): array
    {
        return array_map('strval', array_keys($this->forms));
    }
}
