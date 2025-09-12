<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Attribute;

use Magento\Framework\Exception\NotFoundException;

class Delete extends \Omnyfy\ContentPosts\Controller\Adminhtml\Post\Attribute
{
    /**
     * @var \Omnyfy\ContentPosts\Model\Resource\Eav\AttributeFactory
     */
    private $attributeFactory;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Cache\FrontendInterface $attributeLabelCache,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Eav\Model\EntityFactory $entityFactory,
        \Omnyfy\ContentPosts\Model\Resource\Eav\AttributeFactory $attributeFactory
    ) {
        parent::__construct($context, $attributeLabelCache, $coreRegistry, $resultPageFactory, $entityFactory);
        $this->attributeFactory = $attributeFactory;
    }

    public function execute()
    {
        if (!$this->getRequest()->isPost()) {
            throw new NotFoundException(__('Page not found'));
        }

        $id = $this->getRequest()->getParam('attribute_id');
        $resultRedirect = $this->resultRedirectFactory->create();
        if ($id) {
            $model = $this->attributeFactory->create();

            // entity type check
            $model->load($id);
            if ($model->getEntityTypeId() != $this->_entityTypeId) {
                $this->messageManager->addError(__('We can\'t delete the attribute.'));
                return $resultRedirect->setPath('omnyfy_contentposts/*/');
            }

            try {
                $model->delete();
                $this->messageManager->addSuccess(__('You deleted the post attribute.'));
                return $resultRedirect->setPath('omnyfy_contentposts/*/');
            } catch (\Exception $e) {
                $this->messageManager->addError($e->getMessage());
                return $resultRedirect->setPath(
                    'omnyfy_contentposts/*/edit',
                    ['attribute_id' => $this->getRequest()->getParam('attribute_id')]
                );
            }
        }
        $this->messageManager->addError(__('We can\'t find an attribute to delete.'));
        return $resultRedirect->setPath('omnyfy_contentposts/*/');
    }
}

