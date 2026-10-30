/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */

/**
 * Page Builder "PerfCommerce Form": stores the form as the "PerfCommerce Form" widget directive (master format) and
 * reads form_id back from it. The only parameter is a numeric ID, so the core directive encoding is safe (no free text,
 * unlike PerfCommerce_Modal's button label).
 */
define([
    'Magento_PageBuilder/js/mass-converter/widget-directive-abstract',
    'Magento_PageBuilder/js/utils/object'
], function (WidgetDirectiveAbstract, objectUtils) {
    'use strict';

    var WIDGET_TYPE = 'PerfCommerce\\Forms\\Block\\Widget\\Form';

    var WidgetDirective = function () {
        WidgetDirectiveAbstract.apply(this, arguments);
    };

    WidgetDirective.prototype = Object.create(WidgetDirectiveAbstract.prototype);
    WidgetDirective.prototype.constructor = WidgetDirective;

    /**
     * Read form_id from the stored directive.
     *
     * @param {Object} data
     * @param {Object} config
     * @return {Object}
     */
    WidgetDirective.prototype.fromDom = function (data, config) {
        var attributes = WidgetDirectiveAbstract.prototype.fromDom.call(this, data, config);

        data['form_id'] = attributes['form_id'] || '';

        return data;
    };

    /**
     * Write the directive; nothing is written until a form is selected.
     *
     * @param {Object} data
     * @param {Object} config
     * @return {Object}
     */
    WidgetDirective.prototype.toDom = function (data, config) {
        var formId = parseInt(data['form_id'], 10);

        if (!formId) {
            return data;
        }
        objectUtils.set(
            data,
            config['html_variable'],
            this.buildDirective({type: WIDGET_TYPE, 'form_id': String(formId)})
        );

        return data;
    };

    return WidgetDirective;
});
