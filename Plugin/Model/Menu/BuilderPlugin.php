<?php
namespace Omnyfy\ContentPosts\Plugin\Model\Menu;


use Magento\Backend\Model\Menu\Builder;
use Magento\Backend\Model\Menu;
use Magento\Backend\Model\Menu\ItemFactory;

class BuilderPlugin
{
    /**
     * @var ItemFactory
     */
    protected $menuItemFactory;

    protected $postTypeCollectionFactory;

    protected $session;

    protected $postCollectionFactory;

    public function __construct(
        \Magento\Backend\Model\Session $session,
        \Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory $postTypeCollectionFactory,
        ItemFactory $menuItemFactory,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory
    ) {
        $this->session = $session;
        $this->postTypeCollectionFactory = $postTypeCollectionFactory;
        $this->menuItemFactory = $menuItemFactory;
        $this->postCollectionFactory = $postCollectionFactory;
    }


    /**
     * @param Builder $subject
     * @param Menu $menu
     * @return Menu
     */
    public function afterGetResult(Builder $subject, Menu $menu)
    {
        $vendorInfo = $this->session->getVendorInfo();
        $postTypeCollection = $this->postTypeCollectionFactory->create();
        if(count($postTypeCollection)) {
            foreach ($postTypeCollection as $postType) {
                // check to show menu items
                if((!empty($vendorInfo)) && (!$postType->getData('is_vendor_assignment_enabled')))
                {
                    continue ;
                }

                $item = $this->menuItemFactory->create([
                    'data' => [
                        'parent_id' => 'Omnyfy_ContentPosts::post_type',
                        'id' => 'Omnyfy_ContentPosts::post_type_'.$postType->getTypeId(),
                        'title' => $postType->getTypeName(),
                        'resource' => 'Omnyfy_ContentPosts::post_type_'.$postType->getTypeId(),
                        'action' => 'omnyfy_contentposts/post/index/type_id/'.$postType->getTypeId()
                    ]
                ]);

                $menu->add($item, 'Omnyfy_ContentPosts::post');
            }

        }
        if(!empty($vendorInfo)){
            $menu->remove('Omnyfy_ContentPosts::contentposts_type');
            $menu->remove('Omnyfy_ContentPosts::contentposts');
        }
        return $menu;
    }

}
