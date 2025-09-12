require([
    'jquery'
    ], function ($) {

    // Get current path without trailing slash
    var currentPath = window.location.pathname.replace(/\/$/, '');
    // Extract last segment after last slash
    var segments = currentPath.split('/');
    var lastSegment = segments[segments.length - 1];
    if (lastSegment) {
        // Find parent category item with matching data-iditifer-seo
        var $parentCategory = $('.post-categories .categories-container .category-item[data-iditifer-seo="' + lastSegment + '"]');
        if ($parentCategory.length) {
            $parentCategory.addClass('active');
            // Show subcategories if any
            var categoryId = $parentCategory.attr('data-id');
            var $subWrapper = $('.post-categories .sub-children-categories .wrapper');
            if ($subWrapper.find('[data-parent-id="' + categoryId + '"]').length) {
                $subWrapper.slideDown();
                $subWrapper.find('.category-item').addClass('hidden');
                $subWrapper.find('.category-item[data-parent-id="' + categoryId + '"]').removeClass('hidden');
            }
        }
        // Also check subcategory items
        var $subCategory = $('.post-categories .sub-children-categories .category-item-title[data-iditifer-seo="' + lastSegment + '"]');
        if ($subCategory.length) {
            $subCategory.closest('.category-item').addClass('active');
            // Also activate parent category
            var parentId = $subCategory.closest('.category-item').attr('data-parent-id');
            var $parentCategory = $('.post-categories .categories-container .category-item[data-id="' + parentId + '"]');
            if ($parentCategory.length) {
                $parentCategory.addClass('active');
                $('.post-categories .sub-children-categories .wrapper').slideDown();
                $('.post-categories .sub-children-categories .category-item').addClass('hidden');
                $('.post-categories .sub-children-categories .category-item[data-parent-id="' + parentId + '"]').removeClass('hidden');
            }
        }
    }

    $(document).on("click",".post-categories .categories-container .category-item",function(e) {
        var categoryId = $(this).attr('data-id');
        e.preventDefault();
            var identifierSeo = $(this).attr('data-iditifer-seo');
            // Get current path without query string or hash
            var currentPath = window.location.pathname.replace(/\/$/, ''); // remove trailing slash if any
            // Append the new identifierSeo
            var newUrl = currentPath + '/' + identifierSeo;
            // Build full URL with origin
            var fullUrl = window.location.origin + newUrl;
            // Redirect to new URL
            window.location.replace(fullUrl);
        /* else {
            if ($(this).hasClass('active')) {
                $('.post-categories .sub-children-categories .wrapper').slideUp();
                $(this).removeClass('active');
                $('.post-categories .categories-container .category-item').removeClass('active');
                setTimeout(function(){
                    $('.post-categories .sub-children-categories .category-item').addClass('hidden');
                }, 500);
            } else {
                $('.post-categories .sub-children-categories .wrapper').slideUp();
                setTimeout(function(){
                    $('.post-categories .sub-children-categories .category-item').addClass('hidden');
                    $('.post-categories .sub-children-categories .category-item').each(function(){
                        var parent_id = $(this).attr('data-parent-id');
                        if (parent_id == categoryId){
                            $(this).removeClass('hidden');
                        }
                    });
                    $('.post-categories .sub-children-categories .wrapper').slideDown();
                }, 300);

                $('.post-categories .categories-container .category-item').removeClass('active');
                $('.post-categories .sub-children-categories .category-item').removeClass('active');
                $(this).addClass('active');
            }
        }*/
    });

    $(document).on("click", ".post-categories .sub-children-categories .category-item-title", function (e) {
        e.preventDefault();
        var identifierSeo = $(this).attr('data-iditifer-seo');
        // Get current path without query string or hash
        var currentPath = window.location.pathname.replace(/\/$/, ''); // remove trailing slash if any
        // Append the new identifierSeo
        var newUrl = currentPath + '/' + identifierSeo;
        // Build full URL with origin
        var fullUrl = window.location.origin + newUrl;
        // Redirect to new URL
        window.location.replace(fullUrl);
    });


});

