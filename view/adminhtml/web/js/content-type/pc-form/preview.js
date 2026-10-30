/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */

/**
 * Stage preview of the Page Builder "PerfCommerce Form": shows which form is placed, its field count, delivery and display.
 * The form itself only renders on the storefront (Hyvä).
 */
define([
    'knockout',
    'mage/translate',
    'Magento_PageBuilder/js/content-type/preview'
], function (ko, $t, PreviewBase) {
    'use strict';

    var Preview = function () {
        this.formLabel = ko.observable('');
        this.detailText = ko.observable('');
        // The base constructor calls bindEvents(), which subscribes to later data changes.
        PreviewBase.apply(this, arguments);
        this.updateText(this.contentType.dataStore.getState());
    };

    Preview.prototype = Object.create(PreviewBase.prototype);
    Preview.prototype.constructor = Preview;

    /**
     * Update the placeholder text whenever the element's data changes.
     */
    Preview.prototype.bindEvents = function () {
        PreviewBase.prototype.bindEvents.call(this);
        this.contentType.dataStore.subscribe(this.updateText.bind(this));
    };

    /**
     * @param {Object} data
     */
    Preview.prototype.updateText = function (data) {
        var options = ((this.config['additional_data'] || {}).formConfig || {}).options || [],
            formId = String(data['form_id'] || ''),
            option = options.filter(function (item) {
                return String(item.value) === formId;
            })[0];

        if (!formId) {
            this.formLabel($t('Form: none selected'));
            this.detailText($t('Edit this element to choose a form.'));
            return;
        }
        this.formLabel($t('Form: %1').replace('%1', option ? option.label : '#' + formId));
        this.detailText(option ? option.detail : $t('This form no longer exists.'));
    };

    return Preview;
});
