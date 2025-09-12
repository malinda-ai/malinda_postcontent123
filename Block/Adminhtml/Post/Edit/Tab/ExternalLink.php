<?php

namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit\Tab;

class ExternalLink extends \Magento\Backend\Block\Widget\Form\Generic implements \Magento\Backend\Block\Widget\Tab\TabInterface
{

    protected $_yesNo;

    protected $linkButton;

    public function __construct(
        \Magento\Config\Model\Config\Source\Yesno $yesNo,
        \Omnyfy\ContentPosts\Model\PostType\Config\LinkButton $linkButton,
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        array $data = []
    )
    {
        $this->_yesNo = $yesNo;
        $this->linkButton = $linkButton;
        parent::__construct($context, $registry, $formFactory, $data);
    }


    public function getTabLabel()
    {
        return __('External Link');
    }

    public function getTabTitle()
    {
        return __('External Link');
    }

    public function canShowTab()
    {
        return true;
    }

    public function isHidden()
    {
        return false;
    }

    public function isAjaxLoaded()
    {
        return false;
    }

    protected function _prepareForm()
    {
        /** @var \Magento\Framework\Data\Form $form */
        $form = $this->_formFactory->create();
        $fieldset = $form->addFieldset('base_fieldset', ['legend' => __('External Link')]);

        $fieldset->addField(
            'is_external_link_enable',
            'select',
            [
                'name' => 'post[is_external_link_enable]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
                'label' => __('Enable External Link'),
                'title' => __('Enable External Link'),
                'values' => $this->_yesNo->toOptionArray()
            ]
        );

        $fieldset->addField(
            'external_link_button_url',
            'text',
            [
                'label' => __('External Link URL'),
                'title' => __('External Link URL'),
                'name' => 'post[external_link_button_url]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
                'note'      => __('URL must contain http or https. Ex: https://google.com/')
            ]
        );
        $fieldset->addField(
            'external_link_button_label',
            'text',
            [
                'label' => __('Button Label'),
                'title' => __('Button Label'),
                'name' => 'post[external_link_button_label]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
            ]
        );
        $fieldset->addField(
            'external_link_button_display',
            'select',
            [
                'label' => __('Display Button Link Location'),
                'title' => __('Display Button Link Location'),
                'name' => 'post[external_link_button_display]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
                'values' => $this->linkButton->toOptionArray()
            ]
        );

        $this->setChild(
            'form_after',
            $this->getLayout()->createBlock('Magento\Backend\Block\Widget\Form\Element\Dependence')
                ->addFieldMap(
                    'is_external_link_enable',
                    'external_link_enable'
                )
                ->addFieldMap(
                    'external_link_button_label',
                    'button_label'
                )
                ->addFieldMap(
                    'external_link_button_url',
                    'button_url'
                )
                ->addFieldMap(
                    'external_link_button_display',
                    'button_display'
                )
                ->addFieldDependence(
                    'button_label',
                    'external_link_enable',
                    '1'
                )
                ->addFieldDependence(
                    'button_url',
                    'external_link_enable',
                    '1'
                )
                ->addFieldDependence(
                    'button_display',
                    'external_link_enable',
                    '1'
                )
        );

        $model = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        $form->setValues($model->getData());
        $this->setForm($form);
        return parent::_prepareForm();
    }

    protected function isLocationBasedProductEnable()
    {
        return (bool)$this->_coreRegistry->registry('post_type')->getIsLocationBasedProductEnable();
    }
}
