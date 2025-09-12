/**
 * Enhanced Search Integration
 * Integrates the SearchAPI with the modernized search box
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // Initialize Search API
    const searchAPI = new SearchAPI({
        baseUrl: BASE_URL + 'contentposts/ajax/search',
        debounceDelay: 300,
        maxSuggestions: 8,
        minQueryLength: 2
    });

    // DOM Elements
    const searchForm = document.getElementById('post-search-form');
    const searchInput = document.getElementById('post-search-input');
    const searchButton = searchForm ? searchForm.querySelector('button[type="submit"]') : null;
    const clearButton = document.getElementById('clear-search');
    const searchSuggestions = document.getElementById('search-suggestions');
    const searchLoading = document.getElementById('search-loading');
    const recentSearchButtons = document.querySelectorAll('.recent-search-btn');

    if (!searchInput || !searchForm) {
        console.warn('Search elements not found');
        return;
    }

    // State management
    let currentQuery = '';
    let currentSuggestions = [];
    let selectedSuggestionIndex = -1;
    let isSearching = false;

    /**
     * Enhanced search functionality with AJAX
     */
    class EnhancedSearchIntegration {
        constructor() {
            this.init();
        }

        init() {
            this.setupEventListeners();
            this.loadInitialData();
            this.setupKeyboardNavigation();
            this.setupAccessibility();
        }

        /**
         * Setup event listeners
         */
        setupEventListeners() {
            // Real-time search suggestions
            searchInput.addEventListener('input', (e) => {
                this.handleSearchInput(e.target.value);
            });

            // Form submission
            searchForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.performSearch(searchInput.value.trim());
            });

            // Clear button
            if (clearButton) {
                clearButton.addEventListener('click', () => {
                    this.clearSearch();
                });
            }

            // Recent search buttons
            recentSearchButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const searchTerm = button.getAttribute('data-search');
                    this.performSearch(searchTerm);
                });
            });

            // Close suggestions when clicking outside
            document.addEventListener('click', (e) => {
                if (!searchForm.contains(e.target)) {
                    this.hideSuggestions();
                }
            });

            // Focus events
            searchInput.addEventListener('focus', () => {
                if (currentSuggestions.length > 0) {
                    this.showSuggestions(currentSuggestions);
                } else if (searchInput.value.length >= searchAPI.minQueryLength) {
                    this.getSuggestions(searchInput.value);
                }
            });
        }

        /**
         * Handle search input with debouncing
         */
        handleSearchInput(query) {
            currentQuery = query.trim();

            // Show/hide clear button
            if (clearButton) {
                clearButton.classList.toggle('cp-hidden', currentQuery === '');
            }

            // Get suggestions if query is long enough
            if (currentQuery.length >= searchAPI.minQueryLength) {
                this.getSuggestions(currentQuery);
            } else {
                this.hideSuggestions();
                currentSuggestions = [];
            }
        }

        /**
         * Get search suggestions via AJAX
         */
        async getSuggestions(query) {
            if (!query || query.length < searchAPI.minQueryLength) {
                return;
            }

            try {
                this.showLoading();
                const suggestions = await searchAPI.getSuggestions(query);
                
                if (suggestions && suggestions.length > 0) {
                    currentSuggestions = suggestions;
                    this.showSuggestions(suggestions);
                } else {
                    this.hideSuggestions();
                }
            } catch (error) {
                console.error('Error getting suggestions:', error);
                this.hideSuggestions();
            } finally {
                this.hideLoading();
            }
        }

        /**
         * Perform full search
         */
        async performSearch(query, redirect = true) {
            if (!query) {
                return;
            }

            if (isSearching) {
                return; // Prevent multiple simultaneous searches
            }

            try {
                isSearching = true;
                this.showLoading();
                this.disableSearchButton();

                // If redirect is false, we can handle results here
                if (!redirect) {
                    const results = await searchAPI.search(query, { limit: 20 });
                    this.handleSearchResults(results);
                    return;
                }

                // For redirect, we'll submit the form normally but track the search
                searchAPI.saveSearchQuery(query, 0, searchAPI.sessionId).catch(() => {
                    // Silently fail analytics
                });

                // Update the input value and submit form
                searchInput.value = query;
                this.hideSuggestions();
                
                // Allow normal form submission to proceed
                const formData = new FormData(searchForm);
                const params = new URLSearchParams(formData);
                window.location.href = searchForm.action + '?' + params.toString();

            } catch (error) {
                console.error('Search error:', error);
                this.showSearchError(error.message);
            } finally {
                isSearching = false;
                this.hideLoading();
                this.enableSearchButton();
            }
        }

        /**
         * Handle search results (for AJAX search)
         */
        handleSearchResults(results) {
            // This could be used to update the page content without redirect
            console.log('Search results:', results);
            
            // Example: Update results container
            const resultsContainer = document.getElementById('search-results');
            if (resultsContainer && results.posts) {
                this.renderSearchResults(results, resultsContainer);
            }
        }

        /**
         * Render search results in container
         */
        renderSearchResults(results, container) {
            const postsHtml = results.posts.map(post => `
                <div class="cp-search-result-item">
                    <div class="cp-search-result-image">
                        <img src="${post.image}" alt="${post.title}" loading="lazy">
                    </div>
                    <div class="cp-search-result-content">
                        <h3><a href="${post.url}">${post.title}</a></h3>
                        <p>${post.excerpt}</p>
                        <div class="cp-search-result-meta">
                            <span class="cp-author">${post.author}</span>
                            <span class="cp-date">${post.publish_date}</span>
                        </div>
                    </div>
                </div>
            `).join('');

            container.innerHTML = `
                <div class="cp-search-results-summary">
                    <p>Found ${results.total_count} results for "${results.query}" in ${results.search_time}s</p>
                </div>
                <div class="cp-search-results-list">
                    ${postsHtml}
                </div>
            `;
        }

        /**
         * Show search suggestions
         */
        showSuggestions(suggestions) {
            if (!searchSuggestions || !suggestions || suggestions.length === 0) {
                this.hideSuggestions();
                return;
            }

            const suggestionsHtml = suggestions.map((suggestion, index) => {
                const typeIcon = this.getSuggestionIcon(suggestion.type);
                const highlightedText = suggestion.highlight || suggestion.text;
                
                return `
                    <div class="cp-search-suggestion" 
                         role="option" 
                         data-index="${index}"
                         data-text="${suggestion.text}"
                         data-type="${suggestion.type}"
                         data-url="${suggestion.url || ''}"
                         aria-label="Search suggestion: ${suggestion.text}">
                        <div class="cp-suggestion-icon">${typeIcon}</div>
                        <div class="cp-suggestion-content">
                            <div class="cp-suggestion-text">${highlightedText}</div>
                            ${suggestion.category ? `<div class="cp-suggestion-category">in ${suggestion.category}</div>` : ''}
                        </div>
                        ${suggestion.count ? `<div class="cp-suggestion-count">${suggestion.count}</div>` : ''}
                    </div>
                `;
            }).join('');

            searchSuggestions.innerHTML = suggestionsHtml;
            searchSuggestions.classList.remove('cp-hidden');

            // Add click handlers
            searchSuggestions.querySelectorAll('.cp-search-suggestion').forEach(item => {
                item.addEventListener('click', () => {
                    const text = item.getAttribute('data-text');
                    const url = item.getAttribute('data-url');
                    
                    if (url) {
                        window.location.href = url;
                    } else {
                        this.performSearch(text);
                    }
                });
            });

            // Reset selection
            selectedSuggestionIndex = -1;
        }

        /**
         * Hide search suggestions
         */
        hideSuggestions() {
            if (searchSuggestions) {
                searchSuggestions.classList.add('cp-hidden');
                selectedSuggestionIndex = -1;
            }
        }

        /**
         * Get icon for suggestion type
         */
        getSuggestionIcon(type) {
            const icons = {
                'query': '🔍',
                'category': '📁',
                'tag': '🏷️',
                'author': '👤',
                'recent': '🕐',
                'popular': '🔥'
            };
            return icons[type] || '🔍';
        }

        /**
         * Setup keyboard navigation
         */
        setupKeyboardNavigation() {
            searchInput.addEventListener('keydown', (e) => {
                const suggestions = searchSuggestions.querySelectorAll('.cp-search-suggestion');
                
                switch (e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        this.navigateSuggestions(1, suggestions);
                        break;
                    case 'ArrowUp':
                        e.preventDefault();
                        this.navigateSuggestions(-1, suggestions);
                        break;
                    case 'Enter':
                        if (selectedSuggestionIndex >= 0 && suggestions[selectedSuggestionIndex]) {
                            e.preventDefault();
                            suggestions[selectedSuggestionIndex].click();
                        }
                        break;
                    case 'Escape':
                        this.hideSuggestions();
                        break;
                }
            });
        }

        /**
         * Navigate through suggestions with keyboard
         */
        navigateSuggestions(direction, suggestions) {
            if (suggestions.length === 0) return;

            // Remove previous highlight
            if (selectedSuggestionIndex >= 0 && suggestions[selectedSuggestionIndex]) {
                suggestions[selectedSuggestionIndex].classList.remove('cp-highlighted');
            }

            // Update index
            selectedSuggestionIndex += direction;
            
            if (selectedSuggestionIndex < 0) {
                selectedSuggestionIndex = suggestions.length - 1;
            } else if (selectedSuggestionIndex >= suggestions.length) {
                selectedSuggestionIndex = 0;
            }

            // Highlight new selection
            if (suggestions[selectedSuggestionIndex]) {
                suggestions[selectedSuggestionIndex].classList.add('cp-highlighted');
                suggestions[selectedSuggestionIndex].scrollIntoView({
                    block: 'nearest'
                });
            }
        }

        /**
         * Setup accessibility features
         */
        setupAccessibility() {
            // Add ARIA attributes
            searchInput.setAttribute('aria-expanded', 'false');
            searchInput.setAttribute('aria-owns', 'search-suggestions');
            searchInput.setAttribute('aria-autocomplete', 'list');

            if (searchSuggestions) {
                searchSuggestions.setAttribute('role', 'listbox');
            }

            // Update ARIA state when showing/hiding suggestions
            const originalShowSuggestions = this.showSuggestions;
            this.showSuggestions = (suggestions) => {
                originalShowSuggestions.call(this, suggestions);
                searchInput.setAttribute('aria-expanded', 'true');
            };

            const originalHideSuggestions = this.hideSuggestions;
            this.hideSuggestions = () => {
                originalHideSuggestions.call(this);
                searchInput.setAttribute('aria-expanded', 'false');
            };
        }

        /**
         * Load initial data
         */
        async loadInitialData() {
            try {
                // Load popular terms in background
                const popularTerms = await searchAPI.getPopularTerms(5);
                
                // Load recent searches
                const recentSearches = await searchAPI.getRecentSearches(3);
                
                // You could display these in the UI if needed
                console.log('Loaded popular terms:', popularTerms);
                console.log('Loaded recent searches:', recentSearches);
                
            } catch (error) {
                // Silently fail for background loading
                console.warn('Failed to load initial search data:', error);
            }
        }

        /**
         * Clear search
         */
        clearSearch() {
            searchInput.value = '';
            searchInput.focus();
            this.hideSuggestions();
            currentQuery = '';
            currentSuggestions = [];
            
            if (clearButton) {
                clearButton.classList.add('cp-hidden');
            }
        }

        /**
         * Show loading state
         */
        showLoading() {
            if (searchLoading) {
                searchLoading.classList.remove('cp-hidden');
            }
            if (searchButton) {
                searchButton.classList.add('cp-hidden');
            }
        }

        /**
         * Hide loading state
         */
        hideLoading() {
            if (searchLoading) {
                searchLoading.classList.add('cp-hidden');
            }
            if (searchButton) {
                searchButton.classList.remove('cp-hidden');
            }
        }

        /**
         * Disable search button
         */
        disableSearchButton() {
            if (searchButton) {
                searchButton.disabled = true;
                searchButton.classList.add('cp-opacity-50');
            }
        }

        /**
         * Enable search button
         */
        enableSearchButton() {
            if (searchButton) {
                searchButton.disabled = false;
                searchButton.classList.remove('cp-opacity-50');
            }
        }

        /**
         * Show search error
         */
        showSearchError(message) {
            // You could implement a toast notification here
            console.error('Search error:', message);
        }
    }

    // Initialize enhanced search integration
    new EnhancedSearchIntegration();

    // Expose search API globally for debugging
    window.searchAPI = searchAPI;
});