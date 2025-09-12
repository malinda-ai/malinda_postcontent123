<?php

namespace Omnyfy\ContentPosts\Setup\Patch\Data;

use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchInterface;

class ClosingAttribute implements DataPatchInterface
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

        $closingDate = [
            'type'          => 'static',
            'backend_type'  => 'datetime',
            'frontend_label' => 'Closing date',
            'backend_model' => 'Magento\Eav\Model\Entity\Attribute\Backend\Datetime',
            'frontend_model' => 'Magento\Eav\Model\Entity\Attribute\Frontend\Datetime',
            'required'      => false,
            'sort_order'    => 400,
            'visible'       => true,
            'system'        => false,
            'frontend_input' => 'date',
        ];

        if(!$eavSetup->getAttributeId(\Omnyfy\ContentPosts\Model\Post::ENTITY, 'closing_date')){
            $eavSetup->addAttribute(\Omnyfy\ContentPosts\Model\Post::ENTITY, 'closing_date', $closingDate);
        }

        $eavSetup->updateAttribute(\Omnyfy\ContentPosts\Model\Post::ENTITY, 'closing_date', $closingDate);

    }
}