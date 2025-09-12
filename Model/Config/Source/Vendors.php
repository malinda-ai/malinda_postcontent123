<?php

namespace Omnyfy\ContentPosts\Model\Config\Source;

class Vendors implements \Magento\Framework\Data\OptionSourceInterface
{
    protected $_vendorCollectionFactory;

    /**
     * @var \Magento\Framework\Registry
     */
    protected $_coreRegistry;

    protected $request;

    public function __construct(
        \Omnyfy\Vendor\Model\Resource\Vendor\CollectionFactory $vendorCollectionFactory,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\App\RequestInterface $request
    ) {
        $this->_vendorCollectionFactory = $vendorCollectionFactory;
        $this->_coreRegistry = $registry;
        $this->request = $request;
    }

    /**
     * {@inheritdoc}
     */
    public function toOptionArray()
    {
        return $this->getVendorsArray();
    }

    /**
     * @return array
     */
    public function getVendorsArray($activeOnly = true)
    {
        /** @var \Omnyfy\Vendor\Model\Resource\Vendor\Collection $vendorCollection */
        $vendorCollection = $this->_vendorCollectionFactory->create();
        if ($activeOnly) {
            $vendorCollection->addFieldToFilter('status', \Omnyfy\Vendor\Model\Source\Status::STATUS_ACTIVE);
        }
        $vendorCollection->load();
        $options = [];
        $options[] = ["value" => NULL, "label" => 'No Vendor'];
        /** @var \Omnyfy\Vendor\Model\Vendor $vendor */
        foreach ($vendorCollection as $vendor) {
            $options[] = ["value" => $vendor->getEntityId(), "label" => $vendor->getName()];
        }

        return $options;
    }
}
