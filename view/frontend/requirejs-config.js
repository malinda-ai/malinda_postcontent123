/**
 * RequireJS configuration for ContentPosts AJAX Search
 */
var config = {
    map: {
        '*': {
            'omnyfy-contentposts-search': 'Omnyfy_ContentPosts/js/search',
            'contentPostsSearch': 'Omnyfy_ContentPosts/js/search',
            'categoryHeaderAutocomplete': 'Omnyfy_ContentPosts/js/category-header-autocomplete'
        }
    },
    paths: {
        'omnyfy-contentposts-search': 'Omnyfy_ContentPosts/js/search',
        'category-header-autocomplete': 'Omnyfy_ContentPosts/js/category-header-autocomplete'
    },
    deps: [
        'jquery'
    ],
    shim: {
        'Omnyfy_ContentPosts/js/search': {
            deps: ['jquery', 'jquery/ui']
        },
        'Omnyfy_ContentPosts/js/category-header-autocomplete': {
            deps: ['jquery', 'mage/url']
        }
    },
    config: {
        mixins: {
            'mage/validation': {
                'Omnyfy_ContentPosts/js/search-validation-mixin': true
            }
        }
    }
};