<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Set;


class Delete  extends \Omnyfy\ContentPosts\Controller\Adminhtml\Post\Set
{
    protected $setAttribute;

    public function __construct(
        \Omnyfy\ContentPosts\Model\PostFactory $postFactory,
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Eav\Model\Entity\Attribute\Set $setAttribute
    ){
        $this->setAttribute = $setAttribute;
        parent::__construct($context, $coreRegistry, $postFactory);
    }

    public function execute()
    {
        try {
            $entityTypeId = $this->_getEntityTypeId();
            $attributeSetId = $this->getRequest()->getParam('id', false);
            /* @var $model \Magento\Eav\Model\Entity\Attribute\Set */
            $model = $this->setAttribute->setEntityTypeId($entityTypeId);

            if ($attributeSetId) {
                $model->load($attributeSetId);
                $model->delete();
            }

            $this->messageManager->addSuccessMessage(__('Deleted the attribute set successfully'));
        } catch (\Exception $exception){
            $this->messageManager->addErrorMessage(__('Error deleting the attribute: '.$exception->getMessage()));
        }

        $resultRedirect = $this->resultRedirectFactory->create();
        $resultRedirect->setPath('omnyfy_contentposts/*');
        return $resultRedirect;
    }

    /**
     * Retrieve catalog product entity type id
     *
     * @return int
     */
    protected function _getEntityTypeId()
    {
        if ($this->_coreRegistry->registry('entityType') === null) {
            $this->_setTypeId();
        }
        return $this->_coreRegistry->registry('entityType');
    }
}
