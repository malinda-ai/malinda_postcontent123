define([
    'Magento_Catalog/js/components/new-category',
    'uiRegistry'
], function (category,uiRegistry) {
    'use strict';

    return category.extend({
        initialize: function () {
            this._super();
            this.setDefaultValue();
            if(this.value() == 0 || this.value() == "")
            {
                // uiRegistry.get("index=related").visible(false);
                this.visible(false);
            }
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
