<?php

namespace Omnyfy\ContentPosts\Setup\Patch\Data;

use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchInterface;

class AddStaticAttributes implements DataPatchInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;
    /**
     * @var EavSetupFactory
     */
    private $eavSetupFactory;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param EavSetupFactory $eavSetupFactory
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        EavSetupFactory $eavSetupFactory
    ) {

        $this->moduleDataSetup = $moduleDataSetup;
        $this->eavSetupFactory = $eavSetupFactory;
    }

    public static function getDependencies()
    {
        return [];
    }

    public function getAliases()
    {
        return [];
    }

    public function apply()
    {
        /** @var EavSetup $eavSetup */
        $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);

        $hiddenStaticAttributes = [
            [
                'code' => 'location_name',
                'label' => 'Location Name'
            ],
            [
                'code' => 'address_full',
                'label' => 'Address Full'
            ],
            [
                'code' => 'address',
                'label' => 'Address'
            ],
            [
                'code' => 'suburd',
                'label' => 'Suburd'
            ],
            [
                'code' => 'region_id',
                'label' => 'Region Id'
            ],
            [
                'code' => 'region',
                'label' => 'Region'
            ],
            [
                'code' => 'country',
                'label' => 'Country'
            ],
            [
                'code' => 'custom_address',
                'label' => 'Address'
            ],
            [
                'code' => 'custom_suburd',
                'label' => 'Suburd'
            ],
            [
                'code' => 'custom_region_id',
                'label' => 'Region Id'
            ],
            [
                'code' => 'custom_region',
                'label' => 'Region'
            ],
            [
                'code' => 'custom_country',
                'label' => 'Country'
            ],
            [
                'code' => 'address_is_valid',
                'label' => 'Is Address Valid?',
                'frontend_input' => 'boolean'
            ],
            [
                'code' => 'latitude',
                'label' => 'Latitude'
            ],
            [
                'code' => 'longitude',
                'label' => 'Longitude'
            ],
            [
                'code' => 'postcode',
                'label' => 'Postcode'
            ],
            [
                'code' => 'post_status',
                'label' => 'Post Status'
            ],
            [
                'code' => 'is_external_link_enable',
                'label' => 'Is External Link Enabled?',
                'frontend_input' => 'boolean'
            ],
            [
                'code' => 'external_link_button_url',
                'label' => 'External Link Url'
            ],
            [
                'code' => 'external_link_button_label',
                'label' => 'External Link Label'
            ],
            [
                'code' => 'external_link_button_display',
                'label' => 'External Link Display'
            ],
            [
                'code' => 'is_featured_post',
                'label' => 'Is Featured Post?',
                'frontend_input' => 'boolean'
            ],
            [
                'code' => 'external_target',
                'label' => 'External Target'
            ],
        ];

        foreach ($hiddenStaticAttributes as $eavAttribute) {
            $sortOrder = 500;
            $attribute = [
                'type'          => 'static',
                'frontend_label' => $eavAttribute['label'],
                'required'      => false,
                'sort_order'    => $sortOrder,
                'visible'       => true,
                'system'        => true,
                'frontend_input' => empty($eavAttribute['frontend_input']) ? 'text' : $eavAttribute['frontend_input'],
            ];
            $sortOrder += 10;
            if(!$eavSetup->getAttributeId(\Omnyfy\ContentPosts\Model\Post::ENTITY, $eavAttribute['code'])){
                $eavSetup->addAttribute(\Omnyfy\ContentPosts\Model\Post::ENTITY, $eavAttribute['code'], $attribute);
            }
            $eavSetup->updateAttribute(\Omnyfy\ContentPosts\Model\Post::ENTITY, $eavAttribute['code'], $attribute);
        }
    }
}
