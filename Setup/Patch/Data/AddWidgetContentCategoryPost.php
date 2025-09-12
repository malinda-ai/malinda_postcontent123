<?php

namespace Omnyfy\ContentPosts\Setup\Patch\Data;

use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchInterface;
use Magento\Theme\Model\ThemeFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;

class AddWidgetContentCategoryPost implements DataPatchInterface
{
    const THEME_CODE = 'Smartwave/porto_rtl';
    /**
     * @var \Magento\Widget\Model\Widget\InstanceFactory
     */
    private $widgetFactory;
    /**
     * @var ThemeFactory
     */
    private $themeFactory;
    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;
    /**
     * @var \Magento\Framework\App\State
     */
    private $state;

    public function __construct(
        \Magento\Widget\Model\Widget\InstanceFactory $widgetFactory,
        ThemeFactory $themeFactory,
        ModuleDataSetupInterface $moduleDataSetup,
        \Magento\Framework\App\State $state
    )
    {
        $this->widgetFactory = $widgetFactory;
        $this->themeFactory = $themeFactory;
        $this->moduleDataSetup = $moduleDataSetup;
        $this->state = $state;
    }

    public function getAliases()
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies()
    {
        return [];
    }

    public function apply()
    {
        try {
            $this->state->setAreaCode(\Magento\Framework\App\Area::AREA_ADMINHTML);
        }
        catch (\Exception $e) {
        }
        $theme = $this->themeFactory->create()->load( self::THEME_CODE,'code');
        $themeId = $theme->getId();
        $widgetData = [
            'instance_type' => 'Omnyfy\ContentPosts\Block\Widget\CategoryPost',
            'instance_code' => 'cms_static_block',
            'theme_id' => $themeId,
            'title' => 'Post Widget',
            'store_ids' => '0',
            'sort_order' => 0,
            'page_groups' => [[
                'page_id' => 1,
                'page_group' => 'pages',
                'layout_handle' => 'default',
                'for' => 'all',
                'pages' => [
                    'page_id' => null,
                    'layout_handle' => 'cms_index_index',
                    'block' => 'main',
                    'for' => 'all',
                    'template' => ''
                ]
            ]]
        ];

        $this->widgetFactory->create()->setData($widgetData)->save();
    }
}
