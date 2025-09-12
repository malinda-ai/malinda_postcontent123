<?php

namespace Omnyfy\ContentPosts\Model\Post\Attribute;

use Magento\Eav\Model\ResourceModel\Attribute\DefaultEntityAttributes\ProviderInterface;

class DefaultAttributes implements ProviderInterface
{

    /**
     * Retrieve default entity static attributes
     *
     * @return string[]
     */
    public function getDefaultAttributes()
    {
        return [
            'entity_id',
            'is_enable',
            'type_id',
            'attribute_set_id',
            'location_name',
            'address',
            'address_full',
            'suburb',
            'region_id',
            'region',
            'country',
            'custom_address',
            'custom_suburb',
            'custom_region_id',
            'custom_region',
            'custom_country',
            'address_is_valid',
            'latitude',
            'longitude',
            'postcode',
            'post_status',
            'is_external_link_enable',
            'external_link_button_url',
            'external_link_button_label',
            'external_link_button_display',
            'is_featured_post'
        ];
    }

}
