<?php

namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit\Tab;

class AddLocation extends \Magento\Backend\Block\Widget\Form\Generic implements \Magento\Backend\Block\Widget\Tab\TabInterface
{
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        array $data = []
    )
    {
        parent::__construct($context, $registry, $formFactory, $data);
    }

    public function getAddressIsValid() {
        $postModel = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        if(!$postModel){
            return 1;
        }
        $addressIsValid = $postModel->getData('address_is_valid');
        return $addressIsValid;
    }

    public function getTabLabel()
    {
        return __('Location Information');
    }

    public function getTabTitle()
    {
        return __('Location Information');
    }

    public function canShowTab()
    {
        return $this->isLocationBasedProductEnable();
    }

    public function isHidden()
    {
        return !$this->isLocationBasedProductEnable();
    }

    public function isAjaxLoaded()
    {
        return false;
    }

    protected function _prepareForm()
    {
        /** @var \Magento\Framework\Data\Form $form */
        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('location_');
        $fieldset = $form->addFieldset('base_fieldset', ['legend' => __('Location Information')]);

        $fieldset->addField(
            'location_name',
            'text',
            [
                'name' => 'post[location_name]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
                'label' => __('Location Name'),
                'title' => __('Location Name'),
                'required' => false
            ]
        );
        if($this->getAddressIsValid()) {
            $fieldset->addField(
                'address_full',
                'text',
                [
                    'name' => 'post[address_full]',
                    'data-form-part' => 'omnyfy_contentposts_post_form',
                    'after_element_js' => '<script>google_map_initialize();</script>',
                    'after_element_html' => '
                    <button type="button" style="margin-top:5px;" class="add-address" manually="1" onclick="myFunction()">Add Address Manually</button>
                    <script type="text/javascript">
                        function myFunction() {
                            if(document.getElementsByClassName("add-address")[0].getAttribute("manually") == "1"){
                                document.getElementsByClassName("add-address")[0].innerHTML = "Cancel and Add address using Address Lookup";
                                document.getElementsByClassName("field-custom_country")[0].style.display = "block";
                                document.getElementsByClassName("field-custom_suburb")[0].style.display = "block";
                                document.getElementsByClassName("field-custom_region")[0].style.display = "block";
                                document.getElementsByClassName("field-custom_address")[0].style.display = "block";
                                document.getElementsByClassName("field-custom_region_id")[0].style.display = "block";
                                document.getElementById("location_address_is_valid").value = "0";
                                document.getElementsByClassName("add-address")[0].setAttribute("manually","0");
                            }else{
                                document.getElementsByClassName("add-address")[0].innerHTML = "Add Address Manually";
                                document.getElementsByClassName("field-custom_country")[0].style.display = "none";
                                document.getElementsByClassName("field-custom_suburb")[0].style.display = "none";
                                document.getElementsByClassName("field-custom_region")[0].style.display = "none";
                                document.getElementsByClassName("field-custom_address")[0].style.display = "none";
                                document.getElementsByClassName("field-custom_region_id")[0].style.display = "none";
                                document.getElementById("location_address_is_valid").value = "1";
                                document.getElementsByClassName("add-address")[0].setAttribute("manually","1");
                            }

                        }
                    </script>',
                    'label' => __('Location Address'), 'title' => __('Location Address'), 'required' => false]
            );
        } else {
            $fieldset->addField(
                'address_full',
                'text',
                [
                    'name' => 'post[address_full]',
                    'data-form-part' => 'omnyfy_contentposts_post_form',
                    'after_element_js' => '<script>google_map_initialize();</script>',
                    'after_element_html' => '
                    <button type="button" style="margin-top:5px;" class="add-address" manually="0" onclick="myFunction()">Cancel and Add address using Address Lookup</button>
                    <script type="text/javascript">
                        function myFunction() {
                            if(document.getElementsByClassName("add-address")[0].getAttribute("manually") == "1"){
                                document.getElementsByClassName("add-address")[0].innerHTML = "Cancel and Add address using Address Lookup";
                                document.getElementsByClassName("field-custom_country")[0].style.display = "block";
                                document.getElementsByClassName("field-custom_suburb")[0].style.display = "block";
                                document.getElementsByClassName("field-custom_region")[0].style.display = "block";
                                document.getElementsByClassName("field-custom_address")[0].style.display = "block";
                                document.getElementsByClassName("field-custom_region_id")[0].style.display = "block";
                                document.getElementById("location_address_is_valid").value = "0";
                                document.getElementsByClassName("add-address")[0].setAttribute("manually","0");
                            }else{
                                document.getElementsByClassName("add-address")[0].innerHTML = "Add Address Manually";
                                document.getElementsByClassName("field-custom_country")[0].style.display = "none";
                                document.getElementsByClassName("field-custom_suburb")[0].style.display = "none";
                                document.getElementsByClassName("field-custom_region")[0].style.display = "none";
                                document.getElementsByClassName("field-custom_address")[0].style.display = "none";
                                document.getElementsByClassName("field-custom_region_id")[0].style.display = "none";
                                document.getElementById("location_address_is_valid").value = "1";
                                document.getElementsByClassName("add-address")[0].setAttribute("manually","1");
                            }

                        }
                    </script>',
                    'label' => __('Location Address'), 'title' => __('Location Address'), 'required' => false]
            );
        }

        //hide field using css in js.phtml
        $fieldset->addField(
            'address_is_valid',
            'text',
            [
                'label' => __('Address is valid'),
                'name' => 'post[address_is_valid]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
            ]
        );
        $fieldset->addField(
            'custom_address',
            'text',
            [
                'label' => __('Address'),
                'name' => 'post[custom_address]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
                'after_element_js' => '<script>google_map_initialize();</script>'
            ]
        );
        $fieldset->addField(
            'custom_suburb',
            'text',
            [
                'label' => __('City'),
                'name' => 'post[custom_suburb]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
            ]
        );
        $fieldset->addField(
            'custom_region_id',
            'text',
            [
                'name' => 'post[custom_region_id]',
                'label' => __('Region Id'),
                'data-form-part' => 'omnyfy_contentposts_post_form',
            ]
        );
        $fieldset->addField(
            'custom_region',
            'text',
            [
                'label' => __('Region'),
                'name' => 'post[custom_region]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
            ]
        );
        $fieldset->addField(
            'custom_country',
            'text',
            [
                'label' => __('Country'),
                'name' => 'post[custom_country]',
                'visible' => false,
                'data-form-part' => 'omnyfy_contentposts_post_form',
            ]
        );
        $fieldset->addField(
            'address',
            'hidden',
            [
                'label' => __('Address'),
                'name' => 'post[address]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
                'after_element_js' => '<script>google_map_initialize();</script>'
            ]
        );
        $fieldset->addField(
            'suburb',
            'hidden',
            [
                'label' => __('City'),
                'name' => 'post[suburb]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
            ]
        );
        $fieldset->addField(
            'region_id',
            'hidden',
            [
                'name' => 'post[region_id]',
                'label' => __('Region Id'),
                'data-form-part' => 'omnyfy_contentposts_post_form',
            ]
        );
        $fieldset->addField(
            'region',
            'hidden',
            [
                'label' => __('Region'),
                'name' => 'post[region]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
            ]
        );
        $fieldset->addField(
            'country',
            'hidden',
            [
                'label' => __('Country'),
                'name' => 'post[country]',
                'visible' => false,
                'data-form-part' => 'omnyfy_contentposts_post_form',
            ]
        );
        $fieldset->addField(
            'latitude',
            'text',
            [
                'name' => 'post[latitude]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
                'label' => __('Latitude'),
                'title' => __('Latitude'),
                'required' => false
            ]
        );
        $fieldset->addField(
            'longitude',
            'text',
            [
                'name' => 'post[longitude]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
                'label' => __('Longitude'),
                'title' => __('Longitude'),
                'required' => false
            ]
        );
        $fieldset->addField(
            'postcode',
            'text',
            [
                'name' => 'post[postcode]',
                'data-form-part' => 'omnyfy_contentposts_post_form',
                'label' => __('Postcode'),
                'title' => __('Postcode'),
                'required' => false
            ]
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
