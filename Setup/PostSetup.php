<?php

namespace Omnyfy\ContentPosts\Setup;

use Magento\Eav\Setup\EavSetup;

class PostSetup extends EavSetup
{
    public function getDefaultEntities()
    {
        $postEntity = \Omnyfy\ContentPosts\Model\Post::ENTITY;

        $entities = [
            $postEntity => [
                'entity_model' => 'Omnyfy\ContentPosts\Model\Resource\Post',
                'table' => $postEntity. '_entity',
                'additional_attribute_table' => 'omnyfy_post_eav_attribute',
                'entity_attribute_collection' => 'Omnyfy\ContentPosts\Model\Resource\Post\Attribute\Collection',
                'attributes' => [
                    'is_enable' => [
                        'sort_order'    => 10,
                        'type' => 'static',
                        'group'  => 'Post Details',
                    ],
                    'type_id' => [
                        'sort_order'    => 15,
                        'type' => 'static',
                        'group'  => 'Post Details',
                    ],
                    'title' => [
                        'sort_order'    => 20,
                        'type' => 'static',
                        'group'  => 'Post Details',
                    ],
                    'content' => [
                        'sort_order'    => 30,
                        'type' => 'static',
                        'group'  => 'Post Details',
                        'wysiwyg_enabled' => true,
                        'is_html_allowed_on_front' => true,
                    ],
                    'post_type_excerpt' => [
                        'sort_order'    => 40,
                        'type' => 'static',
                        'group'  => 'Post Details',
                    ],
                    'category_ids' => [
                        'sort_order'    => 50,
                        'type' => 'static',
                        'group'  => 'Post Details',
                    ],
                    'author' => [
                        'sort_order'    => 60,
                        'type' => 'static',
                        'group'  => 'Post Details',
                    ],
                    'feature_image' => [
                        'sort_order'    => 70,
                        'type' => 'static',
                        'group'  => 'Post Details',
                    ],
                    'publish_date' => [
                        'sort_order'    => 80,
                        'type' => 'static',
                        'group'  => 'Post Details',
                    ],
                    'related_post_ids' => [
                        'sort_order'    => 90,
                        'type' => 'static',
                        'group'  => 'Post Details',
                    ],
                    'related_vendor_ids' => [
                        'sort_order'    => 100,
                        'type' => 'static',
                        'group'  => 'Post Details',
                    ],
                    'related_product_ids' => [
                        'sort_order'    => 110,
                        'type' => 'static',
                        'group'  => 'Post Details',

                    ],
                    'identifier' => [
                        'type' => 'static',
                        'sort_order'    => 450,
                        'group'         => 'Search Engine Optimisation',
                    ],
                    'meta_title' => [
                        'type' => 'static',
                        'required'      => false,
                        'visible'       => true,
                        'system'        => true,
                        'sort_order'    => 460,
                        'group'         => 'Search Engine Optimisation',
                    ],
                    'search_snippet' => [
                        'type' => 'static',
                        'required'      => false,
                        'visible'       => true,
                        'system'        => true,
                        'sort_order'    => 470,
                        'group'         => 'Search Engine Optimisation',
                    ],
                    'keywords' => [
                        'type' => 'static',
                        'required'      => false,
                        'visible'       => true,
                        'system'        => true,
                        'sort_order'    => 480,
                        'group'         => 'Search Engine Optimisation',
                    ],
                    'vendor_id' => [
                        'type'          => 'static',
                        'label'         => 'Assign To Vendor',
                        'input'         => 'select',
                        'required'      => false,
                        'visible'       => true,
                        'system'        => true,
                    ]
                ]
            ]

        ];

        return $entities;
    }
}
