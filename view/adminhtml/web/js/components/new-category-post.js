define([
    'Magento_Catalog/js/components/new-category'
], function (category) {
    'use strict';

    return category.extend({
        initialize: function () {
            this._super();
            this.setDefaultValue();
            return this;
        },
        setDefaultValue: function () {
            var treeParent = window.treeParent;
            //console.log(treeParent);
            if (treeParent) {
                this.value(treeParent);
            }
        },
    });
});
