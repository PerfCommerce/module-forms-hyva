<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

use Magento\Framework\Phrase;
use PerfCommerce\Forms\Api\Data\FormInterface;

/**
 * Turns a declaration (identifier + settings, as in di.xml) into a validated CodeForm.
 *
 * Settings use the stored form's field names (title, fields, delivery_method, email_to, …). Booleans and numbers may
 * be strings (di.xml passes strings). Unknown settings are errors, so typos don't go unnoticed. Every problem is
 * reported at once.
 */
class CodeFormBuilder
{
    private const STRING_SETTINGS = [
        FormInterface::TITLE, FormInterface::SUBMIT_LABEL, FormInterface::CSS_CLASS, FormInterface::SUCCESS_TYPE,
        FormInterface::SUCCESS_TITLE, FormInterface::SUCCESS_MESSAGE, FormInterface::REDIRECT_URL,
        FormInterface::MODAL_POSITION, FormInterface::MODAL_WIDTH, FormInterface::MODAL_TRIGGER_LABEL,
        FormInterface::DELIVERY_METHOD, FormInterface::EMAIL_SENDER, FormInterface::EMAIL_TO,
        FormInterface::EMAIL_REPLY_TO_MODE, FormInterface::EMAIL_REPLY_TO, FormInterface::EMAIL_REPLY_TO_FIELD,
        FormInterface::EMAIL_CC, FormInterface::EMAIL_BCC, FormInterface::EMAIL_TEMPLATE,
        FormInterface::HUBSPOT_FORM_GUID,
    ];
    private const BOOL_SETTINGS = [
        FormInterface::IS_ACTIVE, FormInterface::SHOW_NEWSLETTER, FormInterface::RECAPTCHA_ENABLED,
        FormInterface::DISPLAY_AS_MODAL, FormInterface::STORE_SUBMISSIONS,
    ];

    /**
     * @param CodeFormFactory $codeFormFactory
     * @param FieldListSerializer $fieldListSerializer
     * @param Validator $validator
     */
    public function __construct(
        private readonly CodeFormFactory $codeFormFactory,
        private readonly FieldListSerializer $fieldListSerializer,
        private readonly Validator $validator
    ) {
    }

    /**
     * Build and validate.
     *
     * @param string $identifier Must start with "code-"
     * @param array<string,mixed> $settings
     * @return CodeForm
     * @throws \InvalidArgumentException Listing every problem.
     */
    public function build(string $identifier, array $settings): CodeForm
    {
        $errors = [];
        $allowed = [...self::STRING_SETTINGS, ...self::BOOL_SETTINGS, FormInterface::FIELDS, FormInterface::STORE_IDS];
        $unknown = array_diff(array_keys($settings), $allowed);
        if ($unknown) {
            $errors[] = sprintf(
                'Unknown setting(s) "%s" (allowed: %s).',
                implode('", "', $unknown),
                implode(', ', $allowed)
            );
        }

        $data = [FormInterface::IDENTIFIER => strtolower(trim($identifier)), FormInterface::IS_ACTIVE => 1];
        foreach (self::STRING_SETTINGS as $key) {
            if (isset($settings[$key]) && $settings[$key] !== '') {
                if (!is_scalar($settings[$key]) && !$settings[$key] instanceof Phrase) {
                    $errors[] = sprintf('"%s" must be a string.', $key);
                    continue;
                }
                $data[$key] = trim((string) $settings[$key]);
            }
        }
        foreach (self::BOOL_SETTINGS as $key) {
            if (array_key_exists($key, $settings)) {
                $value = filter_var($settings[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                $value === null
                    ? $errors[] = sprintf('"%s" must be a boolean.', $key)
                    : $data[$key] = (int) $value;
            }
        }
        $rows = $settings[FormInterface::FIELDS] ?? [];
        if (!is_array($rows)) {
            $errors[] = '"fields" must be a list of field definitions.';
            $rows = [];
        }
        $storeIds = $settings[FormInterface::STORE_IDS] ?? [0];
        $storeIds = is_array($storeIds) ? array_values($storeIds) : [$storeIds];
        $data[FormInterface::STORE_IDS] = array_map('intval', $storeIds);

        $form = $this->codeFormFactory->create();
        $form->setData($data);
        $form->setFields($this->fieldListSerializer->fromArray(array_values($this->translatedRows($rows))));
        $errors = [
            ...$errors,
            ...array_map(static fn (Phrase $error): string => (string) $error, $this->validator->validate($form, true)),
        ];
        if ($errors) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid form declared in code "%s": %s',
                $identifier,
                implode(' ', $errors)
            ));
        }

        return $form;
    }

    /**
     * Rows with translatable di.xml strings (Phrase objects) turned into strings, nested options included.
     *
     * @param array<int|string,mixed> $rows
     * @return array<int|string,mixed>
     */
    private function translatedRows(array $rows): array
    {
        return array_map(
            fn (mixed $value): mixed => is_array($value)
                ? $this->translatedRows($value)
                : ($value instanceof Phrase ? (string) $value : $value),
            $rows
        );
    }
}
