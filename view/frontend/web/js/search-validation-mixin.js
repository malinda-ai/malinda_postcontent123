/**
 * Search validation mixin for ContentPosts search
 */
define([
    'jquery'
], function ($) {
    'use strict';

    return function (widget) {
        $.widget('mage.validation', widget, {
            
            /**
             * Add custom validation rules for search
             */
            _create: function () {
                this._super();
                this.addSearchValidationRules();
            },

            /**
             * Add search-specific validation rules
             */
            addSearchValidationRules: function () {
                var self = this;

                // Add search query validation rule
                $.validator.addMethod(
                    'search-query-length',
                    function (value, element, param) {
                        return this.optional(element) || (value.length >= param.min && value.length <= param.max);
                    },
                    'Search query must be between {0} and {1} characters long'
                );

                // Add search term validation rule  
                $.validator.addMethod(
                    'search-term-valid',
                    function (value, element) {
                        if (this.optional(element)) {
                            return true;
                        }
                        // Allow alphanumeric, spaces, and common punctuation
                        var searchPattern = /^[a-zA-Z0-9\s\-_.,!?'"()\[\]{}@#$%&*+=<>|\\/:;~`]+$/;
                        return searchPattern.test(value);
                    },
                    'Search contains invalid characters'
                );

                // Add no script injection validation
                $.validator.addMethod(
                    'no-script-tags',
                    function (value, element) {
                        if (this.optional(element)) {
                            return true;
                        }
                        // Prevent script tag injection
                        var scriptPattern = /<script[\s\S]*?>[\s\S]*?<\/script>/gi;
                        return !scriptPattern.test(value);
                    },
                    'Invalid search query detected'
                );

                // Add XSS prevention validation
                $.validator.addMethod(
                    'prevent-xss',
                    function (value, element) {
                        if (this.optional(element)) {
                            return true;
                        }
                        // Basic XSS prevention patterns
                        var xssPatterns = [
                            /<[^>]*on\w+\s*=/gi,  // on* event handlers
                            /javascript:/gi,       // javascript: protocol
                            /vbscript:/gi,        // vbscript: protocol
                            /data:text\/html/gi   // data: protocol with HTML
                        ];
                        
                        return !xssPatterns.some(function(pattern) {
                            return pattern.test(value);
                        });
                    },
                    'Search query contains potentially unsafe content'
                );
            }
        });

        return $.mage.validation;
    };
});