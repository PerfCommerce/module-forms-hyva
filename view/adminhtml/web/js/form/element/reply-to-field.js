/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */

/**
 * "Reply-To Field": a select of the form's email fields, built from the field rows being edited.
 */
define([
    'underscore',
    'Magento_Ui/js/form/element/select'
], function (_, Select) {
    'use strict';

    return Select.extend({
        defaults: {
            fieldsPath: 'data.fields',
            emailType: 'email'
        },

        /** @inheritdoc */
        initialize: function () {
            this._super();
            this.refreshOptions();

            return this;
        },

        /**
         * Options = email fields with a name; the current value is kept when it is still one of them.
         */
        refreshOptions: function () {
            var rows = this.source ? this.source.get(this.fieldsPath) : null,
                current = this.value(),
                options = _.chain(_.values(rows || {}))
                    .filter(function (row) {
                        return row && row.type === this.emailType && row.name;
                    }, this)
                    .map(function (row) {
                        return {
                            value: row.name,
                            label: row.label ? row.label + ' (' + row.name + ')' : row.name
                        };
                    })
                    .value();

            this.setOptions(options);
            if (current && _.findWhere(options, {value: current})) {
                this.value(current);
            }
        }
    });
});
