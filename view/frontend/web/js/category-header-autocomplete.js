/**
 * Category Header Autocomplete Search Widget
 * Specialized for the post-search class in category-header.phtml
 */
define([
    'jquery',
    'mage/url'
], function ($, urlBuilder) {
    'use strict';

    $.widget('omnyfy.categoryHeaderAutocomplete', {
        options: {
            searchUrl: '',
            suggestionsUrl: '',
            filtersUrl: '',
            minSearchLength: 2,
            searchDelay: 300,
            maxSuggestions: 8,
            enableHighlighting: true
        },

        _create: function () {
            this.searchTimeout = null;
            this.currentQuery = '';
            this.isLoading = false;
            this.selectedIndex = -1;
            
            this._initElements();
            this._bindEvents();
            this._loadSearchUrls();
        },

        _initElements: function () {
            this.searchInput = this.element.find('#post-search-autocomplete');
            this.searchForm = this.element.find('.autocomplete-search-form');
            this.clearButton = this.element.find('#clear-search-autocomplete');
            this.suggestionsContainer = this.element.find('#autocomplete-suggestions');
            this.suggestionsList = this.element.find('#suggestions-list');
            this.loadingIndicator = this.element.find('#autocomplete-loading');
            this.viewAllButton = this.element.find('#view-all-suggestions');
        },

        _loadSearchUrls: function () {
            // Get URLs from data attributes
            this.options.searchUrl = this.element.data('search-url');
            this.options.suggestionsUrl = this.element.data('suggestions-url');
            this.options.filtersUrl = this.element.data('filters-url');
        },

        _bindEvents: function () {
            var self = this;

            // Search input events
            this.searchInput.on('input', $.proxy(this._onSearchInput, this));
            this.searchInput.on('focus', $.proxy(this._onSearchFocus, this));
            this.searchInput.on('blur', $.proxy(this._onSearchBlur, this));
            this.searchInput.on('keydown', $.proxy(this._onSearchKeydown, this));

            // Clear button events
            this.clearButton.on('click', $.proxy(this._clearSearch, this));

            // Form submission
            this.searchForm.on('submit', $.proxy(this._onFormSubmit, this));

            // View all button
            this.viewAllButton.on('click', $.proxy(this._viewAllResults, this));

            // Document events for closing suggestions
            $(document).on('click', $.proxy(this._onDocumentClick, this));
        },

        _onSearchInput: function (event) {
            var query = $(event.target).val().trim();
            
            this._toggleClearButton(query.length > 0);
            this.currentQuery = query;
            
            if (this.searchTimeout) {
                clearTimeout(this.searchTimeout);
            }

            if (query.length >= this.options.minSearchLength) {
                this.searchTimeout = setTimeout($.proxy(function () {
                    this._loadSuggestions(query);
                }, this), this.options.searchDelay);
            } else {
                this._hideSuggestions();
            }
        },

        _onSearchFocus: function () {
            var query = this.searchInput.val().trim();
            if (query.length >= this.options.minSearchLength) {
                this._loadSuggestions(query);
            }
        },

        _onSearchBlur: function () {
            // Delay hiding to allow clicking on suggestions
            setTimeout($.proxy(this._hideSuggestions, this), 200);
        },

        _onSearchKeydown: function (event) {
            var suggestions = this.suggestionsList.find('.suggestion-item');
            
            switch (event.keyCode) {
                case 38: // Up arrow
                    event.preventDefault();
                    this._navigateSuggestions(-1, suggestions);
                    break;
                    
                case 40: // Down arrow
                    event.preventDefault();
                    this._navigateSuggestions(1, suggestions);
                    break;
                    
                case 13: // Enter
                    event.preventDefault();
                    if (this.selectedIndex >= 0 && suggestions.length > 0) {
                        this._selectSuggestion(suggestions.eq(this.selectedIndex));
                    } else {
                        this.searchForm.submit();
                    }
                    break;
                    
                case 27: // Escape
                    this._hideSuggestions();
                    this.searchInput.blur();
                    break;
            }
        },

        _onFormSubmit: function (event) {
            // Allow normal form submission with current search value
            var query = this.searchInput.val().trim();
            if (query.length === 0) {
                event.preventDefault();
                return false;
            }
            this._hideSuggestions();
        },

        _onDocumentClick: function (event) {
            if (!$(event.target).closest('.post-search').length) {
                this._hideSuggestions();
            }
        },

        _navigateSuggestions: function (direction, suggestions) {
            suggestions.removeClass('active');
            
            this.selectedIndex += direction;
            
            if (this.selectedIndex < 0) {
                this.selectedIndex = suggestions.length - 1;
            } else if (this.selectedIndex >= suggestions.length) {
                this.selectedIndex = 0;
            }
            
            suggestions.eq(this.selectedIndex).addClass('active');
        },

        _selectSuggestion: function (suggestion) {
            var text = suggestion.find('.suggestion-text').text();
            this.searchInput.val(text);
            this._hideSuggestions();
            this.searchForm.submit();
        },

        _toggleClearButton: function (show) {
            if (show) {
                this.clearButton.show();
            } else {
                this.clearButton.hide();
            }
        },

        _clearSearch: function () {
            this.searchInput.val('').focus();
            this._toggleClearButton(false);
            this._hideSuggestions();
            this.currentQuery = '';
            this.selectedIndex = -1;
        },

        _viewAllResults: function () {
            var query = this.currentQuery;
            if (query) {
                // Update the form search value and submit
                this.searchInput.val(query);
                this.searchForm.submit();
            }
        },

        _loadSuggestions: function (query) {
            if (this.isLoading || !this.options.suggestionsUrl) {
                return;
            }

            this.isLoading = true;
            this._showLoading();
            
            $.ajax({
                url: this.options.searchUrl,
                type: 'GET',
                data: { 
                    q: query,
                    page_size: this.options.maxSuggestions
                },
                dataType: 'json',
                timeout: 5000,
                success: $.proxy(function (response) {
                    this._handleSuggestionsResponse(response, query);
                }, this),
                error: $.proxy(function () {
                    this._hideSuggestions();
                }, this),
                complete: $.proxy(function () {
                    this.isLoading = false;
                    this._hideLoading();
                }, this)
            });
        },

        _handleSuggestionsResponse: function (response, query) {
            if (response.success && response.data && response.data.items) {
                var items = response.data.items;
                if (items.length > 0) {
                    this._renderSuggestions(items, query);
                    this._showSuggestions();
                } else {
                    this._hideSuggestions();
                }
            } else {
                this._hideSuggestions();
            }
        },

        _renderSuggestions: function (items, query) {
            var self = this;
            this.suggestionsList.empty();
            this.selectedIndex = -1;

            $.each(items, function (index, item) {
                var suggestionHtml = self._buildSuggestionHtml(item, query);
                var $suggestion = $(suggestionHtml);
                
                $suggestion.on('click', function (e) {
                    e.preventDefault();
                    self._selectSuggestion($suggestion);
                });
                
                self.suggestionsList.append($suggestion);
            });
        },

        _buildSuggestionHtml: function (item, query) {
            var title = item.title;
            var excerpt = item.short_content || '';
            
            // Highlight matching terms
            if (this.options.enableHighlighting && query) {
                title = this._highlightText(title, query);
                excerpt = this._highlightText(excerpt, query);
            }
            
            var html = '<li class="suggestion-item">';
            html += '<div class="suggestion-text">' + title + '</div>';
            
            if (item.post_type && item.post_type.name) {
                html += '<div class="suggestion-meta">' + item.post_type.name + '</div>';
            }
            
            if (excerpt) {
                html += '<div class="suggestion-excerpt" style="font-size: 12px; color: #6c757d; margin-top: 4px;">' + this._truncateText(excerpt, 60) + '</div>';
            }
            
            html += '</li>';
            
            return html;
        },

        _highlightText: function (text, query) {
            if (!query || !text) {
                return text;
            }

            var terms = query.split(' ').filter(function(term) {
                return term.length >= 2;
            });
            
            $.each(terms, function(index, term) {
                var regex = new RegExp('(' + term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
                text = text.replace(regex, '<mark>$1</mark>');
            });

            return text;
        },

        _truncateText: function (text, length) {
            if (text.length <= length) {
                return text;
            }
            return text.substr(0, length) + '...';
        },

        _showSuggestions: function () {
            this.suggestionsContainer.show();
        },

        _hideSuggestions: function () {
            this.suggestionsContainer.hide();
            this.suggestionsList.find('.suggestion-item').removeClass('active');
            this.selectedIndex = -1;
        },

        _showLoading: function () {
            this.loadingIndicator.show();
        },

        _hideLoading: function () {
            this.loadingIndicator.hide();
        }
    });

    return $.omnyfy.categoryHeaderAutocomplete;
});