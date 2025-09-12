/**
 * ContentPosts AJAX Search Widget
 * RequireJS module for Magento 2 frontend
 */
define([
    'jquery',
    'mage/url',
    'mage/validation',
    'jquery/ui'
], function ($, urlBuilder) {
    'use strict';

    $.widget('omnyfy.contentPostsSearch', {
        options: {
            searchUrl: '',
            suggestionsUrl: '',
            filtersUrl: '',
            config: {
                enable_ajax: true,
                min_search_length: 2,
                search_delay: 300,
                results_limit: 10,
                enable_suggestions: true,
                enable_filters: true
            },
            validation: {
                searchQueryLength: {min: 2, max: 255},
                enableXssProtection: true,
                enableScriptValidation: true
            },
            mode: 'default' // 'default', 'header', 'sidebar'
        },
=======

        _create: function () {
            this.searchTimeout = null;
            this.currentPage = 1;
            this.currentQuery = '';
            this.currentFilters = {};
            this.isLoading = false;
            this.filtersLoaded = false;
            
            this._initElements();
            this._bindEvents();
            this._loadFilters();
        },

        _initElements: function () {
            // Detect mode based on container class
            this.isHeaderMode = this.element.hasClass('contentposts-search-header');
            this.isSidebarMode = this.element.closest('.sidebar').length > 0;
            
            // Set element selectors based on mode
            var suffix = this.isHeaderMode ? '-header' : '';
            
            this.searchInput = this.element.find('#contentposts-search-input' + suffix);
            this.searchButton = this.element.find('#contentposts-search-button' + suffix);
            this.clearButton = this.element.find('#contentposts-clear-search' + suffix);
            this.suggestionsContainer = this.element.find('#contentposts-search-suggestions' + suffix);
            this.suggestionsList = this.element.find('#contentposts-suggestions-list' + suffix);
            this.resultsContainer = this.element.find('#contentposts-search-results' + suffix);
            this.resultsList = this.element.find('#search-results-list' + suffix);
            this.resultsCount = this.element.find('#search-results-count' + suffix);
            this.loadingIndicator = this.element.find('#search-loading' + suffix);
            this.overlay = this.element.find('#contentposts-search-overlay' + suffix);

            // Elements that may not exist in header mode
            if (!this.isHeaderMode) {
                this.filtersContainer = this.element.find('#contentposts-search-filters');
                this.showFiltersButton = this.element.find('#contentposts-show-filters');
                this.toggleFiltersButton = this.element.find('#contentposts-toggle-filters');
                this.loadMoreButton = this.element.find('#search-load-more');
                this.noResultsMessage = this.element.find('#no-results-message');
                this.pagination = this.element.find('#search-pagination');
                
                // Filter elements
                this.categoryFilter = this.element.find('#search-category-filter');
                this.typeFilter = this.element.find('#search-type-filter');
                this.sortFilter = this.element.find('#search-sort-filter');
            } else {
                // Header mode specific elements
                this.viewAllButton = this.element.find('#contentposts-view-all');
            }
        },

        _bindEvents: function () {
            var self = this;

            // Search input events
            this.searchInput.on('input', $.proxy(this._onSearchInput, this));
            this.searchInput.on('focus', $.proxy(this._onSearchFocus, this));
            this.searchInput.on('blur', $.proxy(this._onSearchBlur, this));
            this.searchInput.on('keydown', $.proxy(this._onSearchKeydown, this));

            // Button events
            this.searchButton.on('click', $.proxy(this._performSearch, this));
            this.clearButton.on('click', $.proxy(this._clearSearch, this));
            
            if (!this.isHeaderMode) {
                this.showFiltersButton.on('click', $.proxy(this._showFilters, this));
                this.toggleFiltersButton.on('click', $.proxy(this._hideFilters, this));
                this.loadMoreButton.on('click', $.proxy(this._loadMore, this));
            } else {
                this.viewAllButton.on('click', $.proxy(this._viewAllResults, this));
            }

            // Filter events
            this.categoryFilter.on('change', $.proxy(this._onFilterChange, this));
            this.typeFilter.on('change', $.proxy(this._onFilterChange, this));
            this.sortFilter.on('change', $.proxy(this._onFilterChange, this));

            // Overlay events
            this.overlay.on('click', $.proxy(this._closeSearch, this));

            // Document events
            $(document).on('click', $.proxy(this._onDocumentClick, this));
        },

        _onSearchInput: function (event) {
            var query = $(event.target).val().trim();
            
            this._toggleClearButton(query.length > 0);
            
            if (this.searchTimeout) {
                clearTimeout(this.searchTimeout);
            }

            if (query.length >= this.options.config.min_search_length) {
                this.searchTimeout = setTimeout($.proxy(function () {
                    if (this.options.config.enable_suggestions) {
                        this._loadSuggestions(query);
                    }
                    this._performSearch();
                }, this), this.options.config.search_delay);
            } else if (query.length === 0) {
                this._clearResults();
                this._hideSuggestions();
            } else {
                this._hideSuggestions();
            }
        },

        _onSearchFocus: function () {
            var query = this.searchInput.val().trim();
            if (query.length >= this.options.config.min_search_length && this.options.config.enable_suggestions) {
                this._loadSuggestions(query);
            }
        },

        _onSearchBlur: function () {
            // Delay hiding suggestions to allow clicking on them
            setTimeout($.proxy(this._hideSuggestions, this), 200);
        },

        _onSearchKeydown: function (event) {
            var suggestions = this.suggestionsList.find('.suggestion-item');
            var active = suggestions.filter('.active');
            
            switch (event.keyCode) {
                case 38: // Up arrow
                    event.preventDefault();
                    if (active.length) {
                        active.removeClass('active').prev('.suggestion-item').addClass('active');
                    } else {
                        suggestions.last().addClass('active');
                    }
                    break;
                    
                case 40: // Down arrow
                    event.preventDefault();
                    if (active.length) {
                        active.removeClass('active').next('.suggestion-item').addClass('active');
                    } else {
                        suggestions.first().addClass('active');
                    }
                    break;
                    
                case 13: // Enter
                    event.preventDefault();
                    if (active.length) {
                        this.searchInput.val(active.text());
                        this._hideSuggestions();
                    }
                    this._performSearch();
                    break;
                    
                case 27: // Escape
                    this._hideSuggestions();
                    this.searchInput.blur();
                    break;
            }
        },

        _onFilterChange: function () {
            this.currentPage = 1;
            this._performSearch();
        },

        _onDocumentClick: function (event) {
            if (!$(event.target).closest('.contentposts-search-container').length) {
                this._hideSuggestions();
            }
        },

        _toggleClearButton: function (show) {
            if (show) {
                this.clearButton.show();
            } else {
                this.clearButton.hide();
            }
        },

        _showFilters: function () {
            this.filtersContainer.slideDown(300);
            this.showFiltersButton.hide();
        },

        _hideFilters: function () {
            this.filtersContainer.slideUp(300);
            this.showFiltersButton.show();
        },

        _clearSearch: function () {
            this.searchInput.val('').focus();
            this._toggleClearButton(false);
            this._clearResults();
            this._hideSuggestions();
            this.currentQuery = '';
            this.currentPage = 1;
        },

        _closeSearch: function () {
            this.resultsContainer.hide();
            this.overlay.hide();
            this._hideSuggestions();
        },

        _performSearch: function () {
            var query = this.searchInput.val().trim();
            
            // Clear any previous validation errors
            this._clearValidationErrors();
            
            // Validate the search query
            var validationResult = this._validateSearchQuery(query);
            if (validationResult !== true) {
                this._showValidationError(validationResult);
                return;
            }
            
            if (query.length < this.options.config.min_search_length && query.length > 0) {
                return;
            }

            this.currentQuery = query;
            this._hideSuggestions();

            if (query.length === 0) {
                this._clearResults();
                return;
            }

            var params = this._buildSearchParams();
            this._executeSearch(params, false);
        },

        /**
         * Validate search input with enhanced security checks
         * @param {string} query - Search query to validate
         * @returns {boolean|string} - true if valid, error message if invalid
         */
        _validateSearchQuery: function (query) {
            if (!query) {
                return true;
            }

            // Length validation
            if (query.length < this.options.validation.searchQueryLength.min) {
                return 'Search query must be at least ' + this.options.validation.searchQueryLength.min + ' characters long.';
            }

            if (query.length > this.options.validation.searchQueryLength.max) {
                return 'Search query is too long (maximum ' + this.options.validation.searchQueryLength.max + ' characters).';
            }

            // XSS protection
            if (this.options.validation.enableXssProtection) {
                var xssPatterns = [
                    /<[^>]*on\w+\s*=/gi,  // on* event handlers
                    /javascript:/gi,       // javascript: protocol
                    /vbscript:/gi,        // vbscript: protocol
                    /data:text\/html/gi   // data: protocol with HTML
                ];
                
                for (var i = 0; i < xssPatterns.length; i++) {
                    if (xssPatterns[i].test(query)) {
                        return 'Search query contains potentially unsafe content.';
                    }
                }
            }

            // Script tag validation
            if (this.options.validation.enableScriptValidation) {
                var scriptPattern = /<script[\s\S]*?>[\s\S]*?<\/script>/gi;
                if (scriptPattern.test(query)) {
                    return 'Invalid search query detected.';
                }
            }

            // Basic character validation (allow alphanumeric, spaces, and common punctuation)
            var allowedPattern = /^[a-zA-Z0-9\s\-_.,!?'"()\[\]{}@#$%&*+=<>|\\/:;~`]*$/;
            if (!allowedPattern.test(query)) {
                return 'Search contains invalid characters.';
            }

            return true;
        },

        /**
         * Show validation error message
         * @param {string} message - Error message to display
         */
        _showValidationError: function (message) {
            // Remove any existing error messages
            this.element.find('.search-validation-error').remove();
            
            // Create error message element
            var errorEl = $('<div class="search-validation-error">')
                .text(message)
                .css({
                    'color': '#e74c3c',
                    'font-size': '14px',
                    'margin-top': '8px',
                    'padding': '8px 12px',
                    'background-color': '#ffeaa7',
                    'border': '1px solid #fdcb6e',
                    'border-radius': '4px'
                });
            
            // Insert error message after search input
            this.searchInput.closest('.search-input-wrapper').after(errorEl);
            
            // Auto-remove error message after 5 seconds
            setTimeout(function() {
                errorEl.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        },

        /**
         * Clear validation error messages
         */
        _clearValidationErrors: function () {
            this.element.find('.search-validation-error').remove();
        },

        _loadMore: function () {
            if (this.isLoading) return;
            
            this.currentPage++;
            var params = this._buildSearchParams();
            this._executeSearch(params, true);
        },

        _buildSearchParams: function () {
            return {
                q: this.currentQuery,
                page: this.currentPage,
                page_size: this.options.config.results_limit,
                category_id: this.categoryFilter.val(),
                post_type_id: this.typeFilter.val(),
                sort_by: this.sortFilter.val()
            };
        },

        _executeSearch: function (params, append) {
            if (this.isLoading) return;
            
            this.isLoading = true;
            this._showLoading();
            
            if (!append) {
                this.resultsContainer.show();
                this.overlay.show();
            }

            $.ajax({
                url: this.options.searchUrl,
                type: 'GET',
                data: params,
                dataType: 'json',
                success: $.proxy(function (response) {
                    this._handleSearchResponse(response, append);
                }, this),
                error: $.proxy(function () {
                    this._handleSearchError();
                }, this),
                complete: $.proxy(function () {
                    this.isLoading = false;
                    this._hideLoading();
                }, this)
            });
        },

        _handleSearchResponse: function (response, append) {
            if (response.success && response.data) {
                var data = response.data;
                
                if (!append) {
                    this.resultsList.empty();
                }

                if (data.items && data.items.length > 0) {
                    this._renderResults(data.items, append);
                    this._updateResultsCount(data.total_count, response.message);
                    this._updatePagination(data);
                    this.noResultsMessage.hide();
                } else if (!append) {
                    this._showNoResults();
                }
            } else {
                if (!append) {
                    this._showNoResults();
                }
            }
        },

        _handleSearchError: function () {
            this._showErrorMessage('An error occurred while searching. Please try again.');
        },

        _renderResults: function (items) {
            var self = this;
            
            $.each(items, function (index, item) {
                var resultHtml = self._buildResultHtml(item);
                self.resultsList.append(resultHtml);
            });

            // Add click events to result items
            this.resultsList.find('.search-result-item').off('click').on('click', function (e) {
                if (!$(e.target).closest('a').length) {
                    var url = $(this).find('.result-title a').attr('href');
                    if (url) {
                        window.location.href = url;
                    }
                }
            });
        },

        _buildResultHtml: function (item) {
            var itemClass = this.isHeaderMode ? 'search-result-item-header' : 'search-result-item';
            var html = '<div class="' + itemClass + '" data-post-id="' + item.id + '">';
            
            // Image (only for non-header mode)
            if (!this.isHeaderMode && item.image_url) {
                html += '<img src="' + item.image_url + '" alt="" class="result-image" onerror="this.style.display=\'none\'">';
            }
            
            // Title
            html += '<h3 class="result-title">';
            html += '<a href="' + item.url + '">' + item.title + '</a>';
            html += '</h3>';
            
            // Meta information (only for non-header mode)
            if (!this.isHeaderMode) {
                html += '<div class="result-meta">';
                if (item.formatted_date) {
                    html += '<span class="result-date">' + item.formatted_date + '</span>';
                }
                if (item.category && item.category.name) {
                    html += '<span class="result-category">' + item.category.name + '</span>';
                }
                if (item.post_type && item.post_type.name) {
                    html += '<span class="result-type">' + item.post_type.name + '</span>';
                }
                html += '</div>';
            }
            
            // Excerpt
            if (item.short_content) {
                html += '<p class="result-excerpt">' + item.short_content + '</p>';
            }
            
            // Content preview (only for non-header mode)
            if (!this.isHeaderMode && item.content_preview && item.content_preview !== item.short_content) {
                html += '<p class="result-content-preview">' + item.content_preview + '</p>';
            }
            
            html += '</div>';
            return html;
        },

        _viewAllResults: function () {
            // Navigate to full search results page
            var query = this.currentQuery;
            var url = window.location.origin + window.location.pathname + '?search=' + encodeURIComponent(query);
            window.location.href = url;
        },

        _updateResultsCount: function (count, message) {
            this.resultsCount.text(message || count + ' results found');
        },

        _updatePagination: function (data) {
            if (data.page < data.total_pages) {
                this.loadMoreButton.show();
                this.pagination.show();
            } else {
                this.pagination.hide();
            }
        },

        _showNoResults: function () {
            this.resultsList.empty();
            this.noResultsMessage.show();
            this.pagination.hide();
            this.resultsCount.text('No results found');
        },

        _showErrorMessage: function (message) {
            var errorHtml = '<div class="search-error-message"><p>' + message + '</p></div>';
            this.resultsList.html(errorHtml);
            this.pagination.hide();
        },

        _clearResults: function () {
            this.resultsContainer.hide();
            this.resultsList.empty();
            this.overlay.hide();
            this.pagination.hide();
            this.currentPage = 1;
        },

        _showLoading: function () {
            this.loadingIndicator.show();
        },

        _hideLoading: function () {
            this.loadingIndicator.hide();
        },

        _loadSuggestions: function (query) {
            if (!this.options.config.enable_suggestions || query.length < this.options.config.min_search_length) {
                return;
            }

            $.ajax({
                url: this.options.suggestionsUrl,
                type: 'GET',
                data: { q: query },
                dataType: 'json',
                success: $.proxy(function (response) {
                    if (response.success && response.suggestions) {
                        this._renderSuggestions(response.suggestions);
                    }
                }, this),
                error: function () {
                    // Silently fail for suggestions
                }
            });
        },

        _renderSuggestions: function (suggestions) {
            this.suggestionsList.empty();
            
            if (suggestions.length === 0) {
                this._hideSuggestions();
                return;
            }

            var self = this;
            $.each(suggestions, function (index, suggestion) {
                var item = $('<li class="suggestion-item">' + suggestion + '</li>');
                item.on('click', function () {
                    self.searchInput.val(suggestion);
                    self._hideSuggestions();
                    self._performSearch();
                });
                self.suggestionsList.append(item);
            });

            this.suggestionsContainer.show();
        },

        _hideSuggestions: function () {
            this.suggestionsContainer.hide();
            this.suggestionsList.find('.suggestion-item').removeClass('active');
        },

        _loadFilters: function () {
            if (this.filtersLoaded || !this.options.config.enable_filters) {
                return;
            }

            $.ajax({
                url: this.options.filtersUrl,
                type: 'GET',
                dataType: 'json',
                success: $.proxy(function (response) {
                    if (response.success && response.filters) {
                        this._populateFilters(response.filters);
                        this.filtersLoaded = true;
                    }
                }, this),
                error: function () {
                    // Silently fail for filters
                }
            });
        },

        _populateFilters: function (filters) {
            var self = this;

            // Populate categories
            if (filters.categories) {
                $.each(filters.categories, function (index, category) {
                    self.categoryFilter.append('<option value="' + category.id + '">' + category.name + '</option>');
                });
            }

            // Populate post types
            if (filters.post_types) {
                $.each(filters.post_types, function (index, type) {
                    self.typeFilter.append('<option value="' + type.id + '">' + type.name + '</option>');
                });
            }
        }
    });

    return $.omnyfy.contentPostsSearch;
});