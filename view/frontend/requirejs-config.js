/**
 * RequireJS configuration for ContentPosts AJAX Search
 */
var config = {
    map: {
        '*': {
            'omnyfy-contentposts-search': 'Omnyfy_ContentPosts/js/search',
            'contentPostsSearch': 'Omnyfy_ContentPosts/js/search'
        }
    },
    paths: {
        'omnyfy-contentposts-search': 'Omnyfy_ContentPosts/js/search'
    },
    deps: [
        'jquery'
    ],
    shim: {
        'Omnyfy_ContentPosts/js/search': {
            deps: ['jquery', 'jquery/ui']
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