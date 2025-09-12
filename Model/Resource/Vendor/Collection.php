<?php

namespace Omnyfy\ContentPosts\Model\Resource\Vendor;

use Omnyfy\Vendor\Model\Resource\Vendor\Collection as VendorCollection;

class Collection extends VendorCollection
{
    protected function _renderFiltersBefore()
    {
        parent::_renderFiltersBefore();
        $this->getSelect()->reset(\Magento\Framework\DB\Select::WHERE);

        $currentUser = $this->_adminSession->getUser();
        $userStores = $this->_userHelper->getUserStores($currentUser->getUserId());
        $vendorInfo = $this->getBackendSession()->getVendorInfo();

        if (!empty($vendorInfo)) {
            if ($userStores) {
                $this->filterWebsite($userStores);
            } else {
                $this->filterWebsite($vendorInfo['website_ids']);
            }
        }
    }
}
