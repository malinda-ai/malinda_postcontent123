<?php

declare(strict_types=1);

namespace Omnyfy\ContentPosts\Setup\Patch\Data;

use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Eav\Setup\EavSetupFactory;

class AddEavAttribute implements DataPatchInterface
{
    protected $postSetupFactory;
    private $eavSetupFactory;
    private $widgetFactory;
    protected $scopeConfigInterface;
    protected $moduleDataSetup;
    protected $storeManager;

    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        \Omnyfy\ContentPosts\Setup\PostSetupFactory $postSetupFactory,
        \Magento\Widget\Model\Widget\InstanceFactory $widgetFactory,
        EavSetupFactory $eavSetupFactory
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->postSetupFactory = $postSetupFactory;
        $this->widgetFactory = $widgetFactory;
        $this->eavSetupFactory = $eavSetupFactory;
    }
    /**
     * @inheritDoc
     */
    public function apply()
    {
        $this->moduleDataSetup->startSetup();
        $setup = $this->moduleDataSetup;

        $postSetup = $this->postSetupFactory->create(['setup' => $setup]);
        $postSetup->installEntities();

        $postEntity = \Omnyfy\ContentPosts\Model\Post::ENTITY;

        $attributeModel = $postSetup->getEntityType($postEntity, 'attribute_model');
        if ('Omnyfy\\ContentPosts\\Model\\Resource\\Post\\Eav\\Attribute' !== $attributeModel) {
            $postSetup->updateEntityType(
                $postEntity,
                'attribute_model',
                'Omnyfy\\ContentPosts\\Model\\Resource\\Post\\Eav\\Attribute'
            );
        }

        $toLabel = [
            'is_enable' => 'Is Enable',
            'type_id' => 'Type Id',
            'post_type_excerpt' => 'Post Type Excerpt',
            'title' => 'Title',
            'identifier' => "Post String Identifier",
            'category_ids' => 'Category Ids',
            'content' => 'Content',
            'feature_image' => 'Feature Image',
            'publish_date' => 'Publish Date',
            'author' => 'Author',
            'related_post_ids' => 'Related Post Ids',
            'related_vendor_ids' => 'Related Vendor Ids',
            'related_product_ids' => 'Related Product Ids',
            'meta_title' => 'Meta Title',
            'search_snippet' => 'Search Snippet',
            'keywords' => 'Meta Keywords'
        ];

        foreach ($toLabel as $code => $label) {
            $postSetup->updateAttribute($postEntity, $code, 'frontend_label', $label);
        }

        $toImage = ['feature_image'];
        foreach ($toImage as $code) {
            $postSetup->updateAttribute($postEntity, $code, 'frontend_input', 'image');
            $postSetup->updateAttribute(
                $postEntity,
                $code,
                'backend_model',
                'Omnyfy\ContentPosts\Model\Post\Attribute\Backend\Media'
            );
        }

        $toDate = [
            'publish_date'
        ];
        foreach ($toDate as $code) {
            $postSetup->updateAttribute($postEntity, $code, 'frontend_input', 'date');
        }

        $toTextarea = [
            'post_type_excerpt',
            'content'
        ];
        foreach ($toTextarea as $code) {
            $postSetup->updateAttribute($postEntity, $code, 'frontend_input', 'textarea');
        }

        $toDate = [
            'is_enable'
        ];
        foreach ($toDate as $code) {
            $postSetup->updateAttribute($postEntity, $code, 'frontend_input', 'boolean');
        }

        $this->moduleDataSetup->endSetup();
    }

    /**
     * @inheritDoc
     */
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
}
