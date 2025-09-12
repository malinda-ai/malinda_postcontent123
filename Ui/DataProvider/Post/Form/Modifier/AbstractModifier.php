<?php

namespace Omnyfy\ContentPosts\Ui\DataProvider\Post\Form\Modifier;

abstract class AbstractModifier extends \Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\AbstractModifier
{
    const FORM_NAME = 'omnyfy_contentposts_post_form';
    const DATA_SOURCE_DEFAULT = 'post';
    const DATA_SCOPE_PRODUCT = 'data.post';

    /**
     * Name of default general panel
     */
    const DEFAULT_GENERAL_PANEL = 'post-details';
}
