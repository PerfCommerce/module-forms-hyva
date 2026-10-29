<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Form;

use Magento\Framework\Phrase;
use Magento\Framework\Validator\EmailAddress;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Model\Form\EmailList;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\Form\FieldValidator;
use PerfCommerce\Forms\Model\Form\Validator;
use PerfCommerce\Forms\Model\Form\ValueFormat;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Validator::class)]
#[CoversClass(EmailList::class)]
class ValidatorTest extends TestCase
{
    #[Test]
    public function acceptsAValidEmailForm(): void
    {
        self::assertSame([], $this->messages($this->form()));
    }

    #[Test]
    public function acceptsAValidHubspotForm(): void
    {
        self::assertSame([], $this->messages($this->form([
            'getDeliveryMethod' => 'hubspot',
            'getEmailTo' => null,
            'getHubspotFormGuid' => '1A2B3C4D-1234-5678-9abc-0123456789ab',
        ])));
    }

    /**
     * @return array<string, array{array<string,mixed>, string}>
     */
    public static function invalidForms(): array
    {
        return [
            'identifier with uppercase' => [['getIdentifier' => 'Contact'], 'The identifier must start with a letter'],
            'identifier starting with a digit' => [['getIdentifier' => '1contact'], 'must start with a letter'],
            'reserved code- prefix' => [['getIdentifier' => 'code-contact'], 'reserved for forms declared in code'],
            'missing title' => [['getTitle' => ' '], 'The title is required'],
            'long submit label' => [['getSubmitLabel' => str_repeat('x', 256)], 'at most 255 characters'],
            'quote in css class' => [['getCssClass' => 'a"b'], 'CSS classes'],
            'negative store' => [['getStoreIds' => [-1]], 'must not be negative'],
            'bad success type' => [['getSuccessType' => 'popup'], 'not a valid success type'],
            'empty success message' => [['getSuccessTitle' => null, 'getSuccessMessage' => ' '],
                'Enter a success title or message.'],
            'redirect without url' => [['getSuccessType' => 'redirect', 'getRedirectUrl' => null], 'redirect URL'],
            'javascript redirect' => [['getSuccessType' => 'redirect', 'getRedirectUrl' => 'javascript:alert(1)'],
                'redirect URL'],
            'protocol-relative redirect' => [['getSuccessType' => 'redirect', 'getRedirectUrl' => '//evil.test/x'],
                'redirect URL'],
            'backslash redirect' => [['getSuccessType' => 'redirect', 'getRedirectUrl' => '/\\evil.test'],
                'redirect URL'],
            'bad modal position' => [['getModalPosition' => 'top'], 'not a valid modal position'],
            'bad modal width' => [['getModalWidth' => 'xl'], 'not a valid modal width'],
            'bad delivery' => [['getDeliveryMethod' => 'fax'], 'not a valid delivery method'],
            'hubspot without guid' => [['getDeliveryMethod' => 'hubspot', 'getHubspotFormGuid' => 'abc'],
                'GUID of the HubSpot form'],
            'bad sender' => [['getEmailSender' => 'owner@example.com'], 'not a valid sender'],
            'no recipient' => [['getEmailTo' => ' , '], 'at least one recipient'],
            'bad recipient' => [['getEmailTo' => 'ok@example.com, nope'], 'Send To: "nope" is not a valid'],
            'bad cc' => [['getEmailCc' => 'x@'], 'CC: "x@" is not a valid'],
            'bad bcc' => [['getEmailBcc' => 'y'], 'BCC: "y" is not a valid'],
            'no template' => [['getEmailTemplate' => ' '], 'Choose an email template.'],
            'bad reply-to mode' => [['getEmailReplyToMode' => 'sender'], 'not a valid reply-to option'],
            'fixed reply-to invalid' => [['getEmailReplyToMode' => 'static', 'getEmailReplyTo' => 'no'],
                'valid reply-to email address'],
            'reply-to field missing' => [['getEmailReplyToMode' => 'field', 'getEmailReplyToField' => 'nope'],
                'email fields as the reply-to'],
            'reply-to field not an email field' => [['getEmailReplyToMode' => 'field',
                'getEmailReplyToField' => 'name'], 'email fields as the reply-to'],
            'field problems are included' => [['getFields' => new FieldList([new Field('Bad Name', 'X', 'text')])],
                'Field 1 (Bad Name)'],
        ];
    }

    /**
     * @param array<string,mixed> $overrides
     * @param string $expected
     */
    #[Test]
    #[DataProvider('invalidForms')]
    public function reportsInvalidSettings(array $overrides, string $expected): void
    {
        self::assertStringContainsString($expected, implode("\n", $this->messages($this->form($overrides))));
    }

    #[Test]
    public function acceptsStorePathsAndHttpsRedirectsAndFieldReplyTo(): void
    {
        foreach (['/thank-you?x=1', 'https://example.com/thanks', 'http://example.com'] as $url) {
            self::assertSame(
                [],
                $this->messages($this->form(['getSuccessType' => 'redirect', 'getRedirectUrl' => $url])),
                $url
            );
        }
        self::assertSame([], $this->messages($this->form([
            'getEmailReplyToMode' => 'field',
            'getEmailReplyToField' => 'email',
        ])));
    }

    #[Test]
    public function formsDeclaredInCodeMustUseTheCodePrefix(): void
    {
        self::assertStringContainsString(
            'must start with "code-"',
            implode("\n", $this->messages($this->form(), true))
        );
        self::assertSame([], $this->messages($this->form(['getIdentifier' => 'code-contact']), true));
    }

    #[Test]
    public function emailListSplitsOnCommasSemicolonsAndWhitespace(): void
    {
        self::assertSame(
            ['a@example.com', 'b@example.com', 'c@example.com'],
            (new EmailList())->parse(" a@example.com,b@example.com;\nc@example.com  a@example.com ")
        );
        self::assertSame([], (new EmailList())->parse(null));
    }

    /**
     * @param array<string,mixed> $overrides
     * @return FormInterface
     */
    private function form(array $overrides = []): FormInterface
    {
        return $this->createConfiguredStub(FormInterface::class, array_replace([
            'getIdentifier' => 'contact',
            'getTitle' => 'Contact',
            'getSubmitLabel' => 'Send',
            'getSuccessTitle' => 'Thanks',
            'getModalTriggerLabel' => null,
            'getCssClass' => 'my-form',
            'getStoreIds' => [0],
            'getFields' => new FieldList([
                new Field('name', 'Name', 'text', true),
                new Field('email', 'Email', 'email', true, position: 1),
            ]),
            'getSuccessType' => 'message',
            'getSuccessMessage' => '<p>Thanks!</p>',
            'getRedirectUrl' => null,
            'getModalPosition' => 'center',
            'getModalWidth' => 'md',
            'getDeliveryMethod' => 'email',
            'getEmailSender' => 'general',
            'getEmailTo' => 'team@example.com',
            'getEmailCc' => null,
            'getEmailBcc' => null,
            'getEmailTemplate' => 'perfcommerce_forms_email_template',
            'getEmailReplyToMode' => 'none',
            'getEmailReplyTo' => null,
            'getEmailReplyToField' => null,
            'getHubspotFormGuid' => null,
        ], $overrides));
    }

    /**
     * @param FormInterface $form
     * @param bool $declaredInCode
     * @return string[]
     */
    private function messages(FormInterface $form, bool $declaredInCode = false): array
    {
        $validator = new Validator(new FieldValidator(new ValueFormat()), new EmailAddress(), new EmailList());

        return array_map(
            static fn (Phrase $phrase): string => (string) $phrase,
            $validator->validate($form, $declaredInCode)
        );
    }
}
