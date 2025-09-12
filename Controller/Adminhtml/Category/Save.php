<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Category;

use Magento\Backend\App\Action\Context;
use Omnyfy\ContentPosts\Model\Post;

/**
 * Cms category save controller
 */
class Save extends \Omnyfy\ContentPosts\Controller\Adminhtml\Category {

    /**
     * @var \Magento\Framework\Stdlib\DateTime\Filter\Date
     */
    private $dateTime;
    /**
     * @var \Omnyfy\ContentPosts\Helper\Data
     */
    private $data;

    /**
     * @var \Omnyfy\ContentPosts\Model\PostFactory
     */
    protected $postFactory;

    /**
     * @var \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory
     */
    protected $postCollectionFactory;

    public function __construct(
        \Magento\Framework\Stdlib\DateTime\Filter\Date $dateTime,
        \Magento\Framework\View\Layout $layout,
        \Omnyfy\ContentPosts\Model\CategoryFactory $categoryModel,
        \Omnyfy\ContentPosts\Helper\Data $data,
        \Omnyfy\ContentPosts\Model\PostFactory $postFactory,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory,
        Context $context
    ){
        $this->dateTime = $dateTime;
        parent::__construct($layout, $categoryModel, $context);
        $this->data = $data;
        $this->postFactory = $postFactory;
        $this->postCollectionFactory = $postCollectionFactory;
    }

    /**
     * Before model save
     * @param  \Omnyfy\ContentPosts\Model\Category $model
     * @param  \Magento\Framework\App\Request\Http $request
     * @return void
     */
    protected function _beforeSave($model, $request) {
        /* Prepare dates */
        $dateFilter = $this->dateTime;
        $data = $model->getData();

        $filterRules = [];
        foreach (['custom_theme_from', 'custom_theme_to'] as $dateField) {
            if (!empty($data[$dateField])) {
                $filterRules[$dateField] = $dateFilter;
            }
        }

        $inputFilter = new \Zend_Filter_Input(
                $filterRules, [], $data
        );
        $data = $inputFilter->getUnescaped();
        $model->setData($data);

        /* Prepare relative links */
        $data = $request->getPost('data');
        $links = isset($data['links']) ? $data['links'] : null;
        if ($links && is_array($links)) {
            $linkType = 'post';
            if (!empty($links[$linkType]) && is_array($links[$linkType])) {
                $linksData = [];
                foreach ($links[$linkType] as $item) {
                    $linksData[$item['id']] = [
                        'position' => $item['position']
                    ];
                }
                $links[$linkType] = $linksData;
            }
            //}
            $model->setData('links', $links);
        }

        /* Prepare images */
        $data = $model->getData();

        foreach (['category_icon', 'category_banner'] as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                if (!empty($data[$key]['delete'])) {
                    $model->setData($key, null);
                } else {
                    if (isset($data[$key][0]['name']) && isset($data[$key][0]['tmp_name'])) {
                        $image = $data[$key][0]['name'];
                        $model->setData($key, 'omnyfy/post' . DIRECTORY_SEPARATOR . $image);
                        $imageUploader = $this->_objectManager->get(
                                'Omnyfy\ContentPosts\PostImageUpload'
                        );
                        $imageUploader->moveFileFromTmp($image);
                    } else {
                        if (isset($data[$key][0]['name'])) {
                            $model->setData($key, $data[$key][0]['name']);
                        }
                    }
                }
            } else {
                $model->setData($key, null);
            }
        }

    }

    /**
     * After model save
     * @param  \Omnyfy\ContentPosts\Model\Category $model
     * @param  \Magento\Framework\App\Request\Http $request
     * @return void
     */
    protected function _afterSave($model, $request) {
        $model->addData(
                [
                    'parent_id' => $model->getParentId(),
                    'level' => $model->getLevel(),
                ]
        );
        // Comment this function temporarily because of its instablity
        // $this->updateCatePost($model);
    }

    public function updateCatePost($model)
    {
        $data = $model->getData();
        if(isset($data['path'])) {
            $path = $data['path'] . '/' . $data['category_id'];
        } else {
            $path = $data['category_id'];
        }

        if (empty($data['omnyfy_contentposts_post_listing'])) {
            $postRemoves = $this->postCollectionFactory->create()->addFieldToFilter('category_ids', ['like' => '%' . $path . '%'])->getData();
            $this->deleteCatePost($postRemoves, $path);
        } else {
            $assignPost = $data['omnyfy_contentposts_post_listing'];
            $postAdds = $this->postCollectionFactory->create()->addFieldToFilter('entity_id', ['in' => $assignPost])->addFieldToFilter('category_ids', ['nlike' => '%' . $path . '%'])->getData();
            $this->addCatePost($postAdds, $path);
            $postRemoves = $this->postCollectionFactory->create()->addFieldToFilter('category_ids', ['like' => '%' . $path . '%'])->addFieldToFilter('entity_id', ['nin' => $assignPost])->getData();
            $this->deleteCatePost($postRemoves, $path);
        }
    }

    public function addCatePost($postAdds, $path)
    {
        if ($postAdds) {
            foreach ($postAdds as $post) {
                $postAdd = $this->postFactory->create()->load($post['entity_id']);
                $newCate = $post['category_ids'] . ',' . $path;
                $postAdd->setData('category_ids', $newCate);
                $postAdd->save();
            }
        }
    }

    public function deleteCatePost($postRemoves, $path)
    {
        if ($postRemoves) {
            foreach ($postRemoves as $post) {
                $postRemove = $this->postFactory->create()->load($post['entity_id']);
                $newCate = str_replace(',' . $path, "", $postRemove->getData('category_ids'));
                $postRemove->setData('category_ids', $newCate);
                $postRemove->save();
            }
        }
    }
}
