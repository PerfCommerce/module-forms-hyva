/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */

/**
 * One field row of the form builder: a collapsible header "Label (name) · Type", the options grid only for
 * dropdowns, radios and checkbox groups, and a refresh of the reply-to field picker when names or types change.
 */
define([
    'underscore',
    'mage/translate',
    'uiRegistry',
    'Magento_Ui/js/dynamic-rows/record'
], function (_, $t, registry, Record) {
    'use strict';

    return Record.extend({
        defaults: {
            fieldName: '',
            fieldLabel: '',
            fieldType: '',
            fieldRequired: '0',
            optionsName: 'field.options',
            fieldsetName: 'field',
            replyToQuery: 'index = email_reply_to_field',
            imports: {
                fieldName: '${ $.provider }:${ $.dataScope }.name',
                fieldLabel: '${ $.provider }:${ $.dataScope }.label',
                fieldType: '${ $.provider }:${ $.dataScope }.type',
                fieldRequired: '${ $.provider }:${ $.dataScope }.required'
            },
            listens: {
                fieldType: 'updateOptionsVisibility refreshReplyTo',
                fieldName: 'refreshReplyTo',
                fieldLabel: 'refreshReplyTo'
            }
        },

        /** @inheritdoc */
        initObservable: function () {
            this._super().track(['fieldName', 'fieldLabel', 'fieldType', 'fieldRequired']);

            return this;
        },

        /** @inheritdoc */
        initialize: function () {
            this._super();
            this.updateOptionsVisibility();

            if (!this.fieldName) {
                // A new row: open it so its settings can be filled in.
                registry.get(this.name + '.' + this.fieldsetName, function (fieldset) {
                    fieldset.opened(true);
                });
            }

            return this;
        },

        /**
         * Header text of the collapsible row.
         *
         * @returns {String}
         */
        getLabel: function () {
            var parent = this.parentComponent(),
                typeLabels = parent && parent.typeLabels ? parent.typeLabels : {},
                type = typeLabels[this.fieldType] || this.fieldType,
                text = this.fieldLabel || this.fieldName || $t('New Field');

            if (this.fieldName && this.fieldLabel) {
                text += ' (' + this.fieldName + ')';
            }
            if (_.contains([true, 1, '1'], this.fieldRequired)) {
                text += ' *';
            }

            return type ? text + ' · ' + type : text;
        },

        /**
         * Show the options grid only for types whose value is one of the options.
         */
        updateOptionsVisibility: function () {
            var parent = this.parentComponent(),
                optionTypes = parent && parent.optionTypes ? parent.optionTypes : ['select', 'radio', 'checkbox_group'],
                visible = _.contains(optionTypes, this.fieldType);

            registry.get(this.name + '.' + this.optionsName, function (options) {
                options.visible(visible);
            });
        },

        /**
         * The reply-to picker lists the email fields; rebuild its options.
         */
        refreshReplyTo: function () {
            registry.get('ns = ' + this.ns + ', ' + this.replyToQuery, function (picker) {
                picker.refreshOptions();
            });
        },

        /** @inheritdoc */
        destroy: function () {
            var ns = this.ns,
                query = this.replyToQuery;

            this._super();
            // The row's data is removed after the component; refresh once the delete has finished.
            _.defer(function () {
                registry.get('ns = ' + ns + ', ' + query, function (picker) {
                    picker.refreshOptions();
                });
            });
        }
    });
});
