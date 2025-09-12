/**
 * AJAX Search Implementation for Content Posts
 * Real-time search with suggestions and performance optimization
 */

define([
    'jquery',
    'mage/url',
    'mage/translate'
], function ($, urlBuilder, $t) {
    'use strict';

    /**
     * Enhanced Search Widget
     */
    $.widget('omnyfy.enhancedSearch', {
        options: {
            searchUrl: '/contentposts/ajax/search',
            debounceDelay: 300,
            minQueryLength: 2,
            maxSuggestions: 8,
            cacheTimeout: 300000, // 5 minutes
            selectors: {
                searchForm: '#post-search-form',
                searchInput: '#post-search-input',
                searchButton: 'button[type="submit"]',
                clearButton: '#clear-search',
                suggestions: '#search-suggestions',
                loading: '#search-loading'
            }
        },

        /**
         * Widget initialization
         * @private
         */
        _create: function() {
            this.cache = new Map();
            this.abortController = null;
            this.currentQuery = '';
            this.selectedIndex = -1;
            this.sessionId = this._generateSessionId();
            this.metrics = {
                searches: 0,
                cacheHits: 0,
                cacheMisses: 0,
                errors: 0
            };

            this._initElements();
            this._bindEvents();
            this._loadInitialData();
        },

        /**
         * Initialize DOM elements
         * @private
         */
        _initElements: function() {
            this.searchForm = $(this.options.selectors.searchForm);
            this.searchInput = $(this.options.selectors.searchInput);
            this.searchButton = this.searchForm.find(this.options.selectors.searchButton);
            this.clearButton = $(this.options.selectors.clearButton);
            this.suggestions = $(this.options.selectors.suggestions);
            this.loading = $(this.options.selectors.loading);

            if (this.searchInput.length === 0) {
                console.warn('Search input not found');
                return;
            }
        },

        /**
         * Bind event listeners
         * @private
         */
        _bindEvents: function() {
            var self = this;

            // Real-time search suggestions
            this.searchInput.on('input', function(e) {
                self._handleSearchInput(e.target.value);
            });

            // Form submission
            this.searchForm.on('submit', function(e) {
                e.preventDefault();
                self._performSearch(self.searchInput.val().trim());
            });

            // Clear button
            this.clearButton.on('click', function() {
                self._clearSearch();
            });

            // Keyboard navigation
            this.searchInput.on('keydown', function(e) {
                self._handleKeyboardNavigation(e);
            });

            // Focus events
            this.searchInput.on('focus', function() {
                self._handleSearchFocus();
            });

            // Click outside to close
            $(document).on('click', function(e) {
                if (!self.searchForm[0].contains(e.target)) {
                    self._hideSuggestions();
                }
            });

            // Recent search buttons
            $('.recent-search-btn').on('click', function() {
                var searchTerm = $(this).data('search');
                self._performSearch(searchTerm);
            });
        },

        /**
         * Handle search input with debouncing
         * @private
         */
        _handleSearchInput: function(query) {
            var self = this;
            this.currentQuery = query.trim();

            // Show/hide clear button
            this.clearButton.toggleClass('cp-hidden', this.currentQuery === '');

            // Clear previous timeout
            if (this.searchTimeout) {
                clearTimeout(this.searchTimeout);
            }

            // Get suggestions if query is long enough
            if (this.currentQuery.length >= this.options.minQueryLength) {
                this.searchTimeout = setTimeout(function() {
                    self._getSuggestions(self.currentQuery);
                }, this.options.debounceDelay);
            } else {
                this._hideSuggestions();
            }
        },

        /**
         * Get search suggestions via AJAX
         * @private
         */
        _getSuggestions: function(query) {
            var self = this;

            if (!query || query.length < this.options.minQueryLength) {
                return;
            }

            // Check cache first
            var cacheKey = 'suggestions:' + query;
            if (this.cache.has(cacheKey)) {
                var cached = this.cache.get(cacheKey);
                if (Date.now() - cached.timestamp < this.options.cacheTimeout) {
                    this._showSuggestions(cached.data);
                    this.metrics.cacheHits++;
                    return;
                }
                this.cache.delete(cacheKey);
            }
            this.metrics.cacheMisses++;

            // Show loading
            this._showLoading();

            // Cancel previous request
            if (this.currentRequest) {
                this.currentRequest.abort();
            }

            // Make AJAX request
            this.currentRequest = $.ajax({
                url: urlBuilder.build('contentposts/ajax/search'),
                type: 'GET',
                data: {
                    q: query,
                    type: 'suggestions',
                    limit: this.options.maxSuggestions
                },
                dataType: 'json',
                timeout: 5000
            });

            this.currentRequest.done(function(response) {
                self._hideLoading();
                
                if (response.success && response.data && response.data.suggestions) {
                    var suggestions = response.data.suggestions;
                    
                    // Cache suggestions
                    self.cache.set(cacheKey, {
                        data: suggestions,
                        timestamp: Date.now()
                    });

                    self._showSuggestions(suggestions);
                } else {
                    self._hideSuggestions();
                }
            });

            this.currentRequest.fail(function(xhr, status, error) {
                self._hideLoading();
                
                if (status !== 'abort') {
                    console.error('Suggestions request failed:', error);
                    self.metrics.errors++;
                }
                
                self._hideSuggestions();
            });
        },

        /**
         * Perform full search
         * @private
         */
        _performSearch: function(query) {
            if (!query) {
                return;
            }

            // Track search
            this._trackSearch(query);

            // Update input value and submit form
            this.searchInput.val(query);
            this._hideSuggestions();

            // Submit form normally (with page redirect)
            var formData = this.searchForm.serialize();
            window.location.href = this.searchForm.attr('action') + '?' + formData;
        },

        /**
         * Show search suggestions
         * @private
         */
        _showSuggestions: function(suggestions) {
            if (!suggestions || suggestions.length === 0) {
                this._hideSuggestions();
                return;
            }

            var html = '';
            var self = this;

            $.each(suggestions, function(index, suggestion) {
                var typeIcon = self._getSuggestionIcon(suggestion.type);
                var highlightedText = suggestion.highlight || suggestion.text;
                var categoryText = suggestion.category ? '<div class="cp-suggestion-category">in ' + suggestion.category + '</div>' : '';
                var countText = suggestion.count ? '<div class="cp-suggestion-count">' + suggestion.count + '</div>' : '';

                html += '<div class="cp-search-suggestion" ' +
                        'role="option" ' +
                        'data-index="' + index + '" ' +
                        'data-text="' + self._escapeHtml(suggestion.text) + '" ' +
                        'data-type="' + suggestion.type + '" ' +
                        'data-url="' + (suggestion.url || '') + '" ' +
                        'aria-label="Search suggestion: ' + self._escapeHtml(suggestion.text) + '">' +
                        '<div class="cp-suggestion-icon">' + typeIcon + '</div>' +
                        '<div class="cp-suggestion-content">' +
                        '<div class="cp-suggestion-text">' + highlightedText + '</div>' +
                        categoryText +
                        '</div>' +
                        countText +
                        '</div>';
            });

            this.suggestions.html(html).removeClass('cp-hidden');

            // Add click handlers
            this.suggestions.find('.cp-search-suggestion').on('click', function() {
                var text = $(this).data('text');
                var url = $(this).data('url');
                
                if (url) {
                    window.location.href = url;
                } else {
                    self._performSearch(text);
                }
            });

            // Reset selection
            this.selectedIndex = -1;
            this._updateAriaAttributes(true);
        },

        /**
         * Hide search suggestions
         * @private
         */
        _hideSuggestions: function() {
            this.suggestions.addClass('cp-hidden');
            this.selectedIndex = -1;
            this._updateAriaAttributes(false);
        },

        /**
         * Handle keyboard navigation
         * @private
         */
        _handleKeyboardNavigation: function(e) {
            var suggestions = this.suggestions.find('.cp-search-suggestion');
            
            switch (e.keyCode) {
                case 40: // Arrow Down
                    e.preventDefault();
                    this._navigateSuggestions(1, suggestions);
                    break;
                case 38: // Arrow Up
                    e.preventDefault();
                    this._navigateSuggestions(-1, suggestions);
                    break;
                case 13: // Enter
                    if (this.selectedIndex >= 0 && suggestions.eq(this.selectedIndex).length) {
                        e.preventDefault();
                        suggestions.eq(this.selectedIndex).trigger('click');
                    }
                    break;
                case 27: // Escape
                    this._hideSuggestions();
                    break;
            }
        },

        /**
         * Navigate through suggestions
         * @private
         */
        _navigateSuggestions: function(direction, suggestions) {
            if (suggestions.length === 0) return;

            // Remove previous highlight
            suggestions.removeClass('cp-highlighted');

            // Update index
            this.selectedIndex += direction;
            
            if (this.selectedIndex < 0) {
                this.selectedIndex = suggestions.length - 1;
            } else if (this.selectedIndex >= suggestions.length) {
                this.selectedIndex = 0;
            }

            // Highlight new selection
            var selectedSuggestion = suggestions.eq(this.selectedIndex);
            selectedSuggestion.addClass('cp-highlighted');
            
            // Scroll into view
            if (selectedSuggestion[0] && selectedSuggestion[0].scrollIntoView) {
                selectedSuggestion[0].scrollIntoView({
                    block: 'nearest'
                });
            }
        },

        /**
         * Handle search focus
         * @private
         */
        _handleSearchFocus: function() {
            var query = this.searchInput.val().trim();
            if (query.length >= this.options.minQueryLength) {
                this._getSuggestions(query);
            }
        },

        /**
         * Clear search
         * @private
         */
        _clearSearch: function() {
            this.searchInput.val('').focus();
            this._hideSuggestions();
            this.currentQuery = '';
            this.clearButton.addClass('cp-hidden');
        },

        /**
         * Load initial data
         * @private
         */
        _loadInitialData: function() {
            var self = this;
            
            // Load popular terms
            $.ajax({
                url: urlBuilder.build('contentposts/ajax/search'),
                type: 'GET',
                data: {
                    type: 'popular',
                    limit: 5
                },
                dataType: 'json'
            }).done(function(response) {
                if (response.success && response.data && response.data.terms) {
                    // Store popular terms for later use
                    self.popularTerms = response.data.terms;
                }
            }).fail(function() {
                // Silently fail for background loading
            });

            // Load recent searches
            $.ajax({
                url: urlBuilder.build('contentposts/ajax/search'),
                type: 'GET',
                data: {
                    type: 'recent',
                    limit: 3,
                    session_id: this.sessionId
                },
                dataType: 'json'
            }).done(function(response) {
                if (response.success && response.data && response.data.searches) {
                    self.recentSearches = response.data.searches;
                }
            }).fail(function() {
                // Silently fail
            });
        },

        /**
         * Show loading state
         * @private
         */
        _showLoading: function() {
            this.loading.removeClass('cp-hidden');
            this.searchButton.addClass('cp-hidden');
        },

        /**
         * Hide loading state
         * @private
         */
        _hideLoading: function() {
            this.loading.addClass('cp-hidden');
            this.searchButton.removeClass('cp-hidden');
        },

        /**
         * Update ARIA attributes
         * @private
         */
        _updateAriaAttributes: function(expanded) {
            this.searchInput.attr('aria-expanded', expanded);
        },

        /**
         * Get suggestion icon
         * @private
         */
        _getSuggestionIcon: function(type) {
            var icons = {
                'query': '🔍',
                'category': '📁',
                'tag': '🏷️',
                'author': '👤',
                'recent': '🕐',
                'popular': '🔥'
            };
            return icons[type] || '🔍';
        },

        /**
         * Track search for analytics
         * @private
         */
        _trackSearch: function(query) {
            // Track with Google Analytics if available
            if (typeof gtag !== 'undefined') {
                gtag('event', 'search', {
                    search_term: query,
                    search_type: 'post_search'
                });
            }

            // Track with custom analytics
            if (window.searchAnalytics && typeof window.searchAnalytics.track === 'function') {
                window.searchAnalytics.track('search', {
                    query: query,
                    timestamp: Date.now(),
                    session_id: this.sessionId
                });
            }

            // Save to backend for analytics
            $.ajax({
                url: urlBuilder.build('contentposts/ajax/search'),
                type: 'POST',
                data: {
                    action: 'track_search',
                    query: query,
                    session_id: this.sessionId
                },
                dataType: 'json'
            }).fail(function() {
                // Silently fail analytics
            });
        },

        /**
         * Generate session ID
         * @private
         */
        _generateSessionId: function() {
            return 'search_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        },

        /**
         * Escape HTML
         * @private
         */
        _escapeHtml: function(text) {
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },

        /**
         * Public method to perform search
         */
        performSearch: function(query) {
            this._performSearch(query);
        },

        /**
         * Public method to clear search
         */
        clearSearch: function() {
            this._clearSearch();
        },

        /**
         * Public method to get cache stats
         */
        getCacheStats: function() {
            var now = Date.now();
            var valid = 0;
            var expired = 0;
            
            this.cache.forEach(function(value) {
                if (now - value.timestamp < this.options.cacheTimeout) {
                    valid++;
                } else {
                    expired++;
                }
            }, this);

            return {
                total: this.cache.size,
                valid: valid,
                expired: expired,
                hitRate: this.metrics.cacheHits / (this.metrics.cacheHits + this.metrics.cacheMisses) || 0,
                metrics: this.metrics
            };
        }
    });

    /**
     * Auto-initialize enhanced search on elements with data-role="enhanced-search"
     */
    $(document).ready(function() {
        $('[data-role="enhanced-search"]').enhancedSearch();
        
        // Also initialize on the main search form if it exists
        $('#post-search-form').enhancedSearch();
    });

    return $.omnyfy.enhancedSearch;
});