/**
 * Modern Post Interactions JavaScript
 * Enhanced user interactions for Content Posts module
 */

class ContentPostsInteractions {
    constructor() {
        this.init();
        this.setupEventListeners();
    }

    init() {
        this.setupLazyLoading();
        this.setupSmoothScrolling();
        this.setupAnimations();
        this.setupFilterEnhancements();
        this.setupSearchEnhancements();
        this.setupMobileOptimizations();
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        document.addEventListener('DOMContentLoaded', () => {
            this.initializeComponents();
        });

        window.addEventListener('scroll', this.throttle(() => {
            this.handleScrollEffects();
        }, 16));

        window.addEventListener('resize', this.throttle(() => {
            this.handleResize();
        }, 250));
    }

    /**
     * Initialize interactive components
     */
    initializeComponents() {
        this.setupCardHoverEffects();
        this.setupFilterToggle();
        this.setupSearchAutocomplete();
        this.setupImageGallery();
        this.setupSocialSharing();
    }

    /**
     * Setup lazy loading for images
     */
    setupLazyLoading() {
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        const src = img.dataset.src || img.src;
                        
                        // Create a new image to preload
                        const newImg = new Image();
                        newImg.onload = () => {
                            img.src = src;
                            img.classList.remove('cp-opacity-0', 'cp-blur-sm');
                            img.classList.add('cp-opacity-100');
                            observer.unobserve(img);
                        };
                        newImg.src = src;
                    }
                });
            }, {
                rootMargin: '50px 0px',
                threshold: 0.01
            });

            // Observe all images with lazy loading
            document.querySelectorAll('img[loading="lazy"]').forEach(img => {
                img.classList.add('cp-opacity-0', 'cp-blur-sm', 'cp-transition-all', 'cp-duration-500');
                imageObserver.observe(img);
            });
        }
    }

    /**
     * Setup smooth scrolling for anchor links
     */
    setupSmoothScrolling() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', (e) => {
                e.preventDefault();
                const target = document.querySelector(anchor.getAttribute('href'));
                if (target) {
                    const headerOffset = 80;
                    const elementPosition = target.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                    window.scrollTo({
                        top: offsetPosition,
                        behavior: 'smooth'
                    });
                }
            });
        });
    }

    /**
     * Setup scroll-triggered animations
     */
    setupAnimations() {
        if ('IntersectionObserver' in window) {
            const animationObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('cp-animate-in');
                        // Add staggered animation for grid items
                        if (entry.target.classList.contains('cp-stagger')) {
                            const delay = Array.from(entry.target.parentElement.children).indexOf(entry.target) * 100;
                            entry.target.style.animationDelay = `${delay}ms`;
                        }
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });

            // Observe elements for animation
            document.querySelectorAll('.cp-fade-in, .cp-slide-up, .cp-scale-in').forEach(el => {
                el.classList.add('cp-opacity-0');
                animationObserver.observe(el);
            });
        }
    }

    /**
     * Enhanced card hover effects
     */
    setupCardHoverEffects() {
        document.querySelectorAll('.cp-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-4px)';
                card.style.boxShadow = '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1)';
            });

            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0)';
                card.style.boxShadow = '0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1)';
            });
        });
    }

    /**
     * Setup mobile filter toggle
     */
    setupFilterToggle() {
        const filterToggle = document.querySelector('.mobile-filter-toggle');
        const sidebar = document.querySelector('.sidebar');
        const filterOverlay = document.createElement('div');
        
        if (filterToggle && sidebar) {
            // Create overlay
            filterOverlay.className = 'cp-fixed cp-inset-0 cp-bg-black cp-bg-opacity-50 cp-z-40 cp-hidden';
            document.body.appendChild(filterOverlay);

            filterToggle.addEventListener('click', () => {
                sidebar.classList.toggle('cp-active');
                filterOverlay.classList.toggle('cp-hidden');
                document.body.classList.toggle('cp-overflow-hidden');
            });

            filterOverlay.addEventListener('click', () => {
                sidebar.classList.remove('cp-active');
                filterOverlay.classList.add('cp-hidden');
                document.body.classList.remove('cp-overflow-hidden');
            });
        }
    }

    /**
     * Enhanced search functionality
     */
    setupSearchEnhancements() {
        const searchInput = document.querySelector('.post-search input[type="text"]');
        if (searchInput) {
            let searchTimeout;
            
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                const query = e.target.value.trim();
                
                if (query.length >= 2) {
                    searchTimeout = setTimeout(() => {
                        this.performSearch(query);
                    }, 300);
                }
            });

            // Add search suggestions
            this.setupSearchSuggestions(searchInput);
        }
    }

    /**
     * Setup search autocomplete/suggestions
     */
    setupSearchSuggestions(searchInput) {
        const suggestionsContainer = document.createElement('div');
        suggestionsContainer.className = 'cp-absolute cp-top-full cp-left-0 cp-right-0 cp-bg-white cp-border cp-border-gray-200 cp-rounded-b-md cp-shadow-lg cp-z-50 cp-hidden';
        
        searchInput.parentElement.classList.add('cp-relative');
        searchInput.parentElement.appendChild(suggestionsContainer);

        // Mock suggestions - replace with actual API call
        const suggestions = [
            'Recent Posts',
            'Popular Categories',
            'Featured Content',
            'Latest Updates'
        ];

        searchInput.addEventListener('focus', () => {
            if (suggestions.length > 0) {
                this.showSuggestions(suggestionsContainer, suggestions);
            }
        });

        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                suggestionsContainer.classList.add('cp-hidden');
            }
        });
    }

    /**
     * Show search suggestions
     */
    showSuggestions(container, suggestions) {
        container.innerHTML = '';
        
        suggestions.forEach(suggestion => {
            const item = document.createElement('div');
            item.className = 'cp-px-4 cp-py-2 cp-text-sm cp-text-gray-700 hover:cp-bg-gray-100 cp-cursor-pointer';
            item.textContent = suggestion;
            
            item.addEventListener('click', () => {
                document.querySelector('.post-search input[type="text"]').value = suggestion;
                container.classList.add('cp-hidden');
            });
            
            container.appendChild(item);
        });
        
        container.classList.remove('cp-hidden');
    }

    /**
     * Perform search (placeholder for AJAX implementation)
     */
    performSearch(query) {
        console.log('Searching for:', query);
        // TODO: Implement AJAX search functionality
        // this.showSearchResults(results);
    }

    /**
     * Setup image gallery lightbox
     */
    setupImageGallery() {
        document.querySelectorAll('.cp-post-content img, .cp-card-image img').forEach(img => {
            img.addEventListener('click', () => {
                this.openLightbox(img.src, img.alt);
            });
            img.style.cursor = 'pointer';
        });
    }

    /**
     * Open image lightbox
     */
    openLightbox(src, alt) {
        const lightbox = document.createElement('div');
        lightbox.className = 'cp-fixed cp-inset-0 cp-bg-black cp-bg-opacity-90 cp-flex cp-items-center cp-justify-center cp-z-50 cp-p-4';
        
        lightbox.innerHTML = `
            <div class="cp-relative cp-max-w-4xl cp-max-h-full">
                <img src="${src}" alt="${alt}" class="cp-max-w-full cp-max-h-full cp-object-contain cp-rounded-lg">
                <button class="cp-absolute cp-top-4 cp-right-4 cp-text-white cp-text-2xl cp-font-bold cp-w-10 cp-h-10 cp-rounded-full cp-bg-black cp-bg-opacity-50 hover:cp-bg-opacity-75 cp-transition-all">
                    ×
                </button>
            </div>
        `;
        
        document.body.appendChild(lightbox);
        document.body.classList.add('cp-overflow-hidden');
        
        // Close lightbox
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox || e.target.tagName === 'BUTTON') {
                document.body.removeChild(lightbox);
                document.body.classList.remove('cp-overflow-hidden');
            }
        });
        
        // ESC key to close
        const closeOnEsc = (e) => {
            if (e.key === 'Escape') {
                document.body.removeChild(lightbox);
                document.body.classList.remove('cp-overflow-hidden');
                document.removeEventListener('keydown', closeOnEsc);
            }
        };
        document.addEventListener('keydown', closeOnEsc);
    }

    /**
     * Setup social sharing
     */
    setupSocialSharing() {
        const shareButtons = document.querySelectorAll('.cp-share-btn');
        
        shareButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const url = encodeURIComponent(window.location.href);
                const title = encodeURIComponent(document.title);
                const platform = button.dataset.platform;
                
                let shareUrl = '';
                switch (platform) {
                    case 'facebook':
                        shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}`;
                        break;
                    case 'twitter':
                        shareUrl = `https://twitter.com/intent/tweet?url=${url}&text=${title}`;
                        break;
                    case 'linkedin':
                        shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${url}`;
                        break;
                    case 'email':
                        shareUrl = `mailto:?subject=${title}&body=${url}`;
                        break;
                }
                
                if (shareUrl) {
                    if (platform === 'email') {
                        window.location.href = shareUrl;
                    } else {
                        this.openShareWindow(shareUrl);
                    }
                }
            });
        });
    }

    /**
     * Open share window
     */
    openShareWindow(url) {
        const width = 600;
        const height = 400;
        const left = (window.innerWidth / 2) - (width / 2);
        const top = (window.innerHeight / 2) - (height / 2);
        
        window.open(url, 'share', `width=${width},height=${height},left=${left},top=${top},scrollbars=yes,resizable=yes`);
    }

    /**
     * Handle scroll effects
     */
    handleScrollEffects() {
        const scrolled = window.pageYOffset;
        const parallaxElements = document.querySelectorAll('.cp-parallax');
        
        parallaxElements.forEach(element => {
            const speed = element.dataset.speed || 0.5;
            const translateY = scrolled * speed;
            element.style.transform = `translateY(${translateY}px)`;
        });
        
        // Sticky filter toggle
        const filterToggle = document.querySelector('.mobile-filter-toggle');
        if (filterToggle && scrolled > 100) {
            filterToggle.classList.add('sticky');
        } else if (filterToggle) {
            filterToggle.classList.remove('sticky');
        }
    }

    /**
     * Handle window resize
     */
    handleResize() {
        // Recalculate layouts if needed
        this.updateMobileLayout();
    }

    /**
     * Mobile optimizations
     */
    setupMobileOptimizations() {
        // Touch gesture support for carousels
        this.setupTouchGestures();
        
        // Optimize image loading for mobile
        if (window.innerWidth < 768) {
            this.optimizeMobileImages();
        }
    }

    /**
     * Setup touch gestures for carousels
     */
    setupTouchGestures() {
        const carousels = document.querySelectorAll('.owl-carousel, .cp-carousel');
        
        carousels.forEach(carousel => {
            let startX, startY, distX, distY;
            
            carousel.addEventListener('touchstart', (e) => {
                const touch = e.touches[0];
                startX = touch.clientX;
                startY = touch.clientY;
            });
            
            carousel.addEventListener('touchmove', (e) => {
                if (!startX || !startY) return;
                
                const touch = e.touches[0];
                distX = touch.clientX - startX;
                distY = touch.clientY - startY;
                
                // Prevent vertical scroll if horizontal swipe
                if (Math.abs(distX) > Math.abs(distY)) {
                    e.preventDefault();
                }
            });
            
            carousel.addEventListener('touchend', () => {
                if (Math.abs(distX) > 50) {
                    if (distX > 0) {
                        this.carouselPrev(carousel);
                    } else {
                        this.carouselNext(carousel);
                    }
                }
                startX = startY = distX = distY = null;
            });
        });
    }

    /**
     * Carousel navigation
     */
    carouselPrev(carousel) {
        // Implementation depends on carousel library
        console.log('Carousel previous');
    }

    carouselNext(carousel) {
        // Implementation depends on carousel library
        console.log('Carousel next');
    }

    /**
     * Optimize mobile images
     */
    optimizeMobileImages() {
        document.querySelectorAll('img').forEach(img => {
            // Add loading optimization for mobile
            if (!img.hasAttribute('loading')) {
                img.setAttribute('loading', 'lazy');
            }
        });
    }

    /**
     * Update mobile layout
     */
    updateMobileLayout() {
        const isMobile = window.innerWidth < 768;
        document.body.classList.toggle('cp-mobile', isMobile);
    }

    /**
     * Enhanced filter functionality
     */
    setupFilterEnhancements() {
        const filterOptions = document.querySelectorAll('.filter-options-item');
        
        filterOptions.forEach(option => {
            const title = option.querySelector('.filter-options-title');
            const content = option.querySelector('.filter-options-content');
            
            if (title && content) {
                title.addEventListener('click', () => {
                    option.classList.toggle('active');
                    
                    if (option.classList.contains('active')) {
                        content.style.maxHeight = content.scrollHeight + 'px';
                    } else {
                        content.style.maxHeight = '0';
                    }
                });
            }
        });

        // AJAX filter functionality
        this.setupAjaxFilters();
    }

    /**
     * Setup AJAX filtering
     */
    setupAjaxFilters() {
        const filterForm = document.querySelector('.post-filter-form');
        if (!filterForm) return;

        const checkboxes = filterForm.querySelectorAll('input[type="checkbox"], input[type="radio"]');
        
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', () => {
                this.throttledFilterUpdate();
            });
        });
    }

    /**
     * Throttled filter update
     */
    get throttledFilterUpdate() {
        if (!this._throttledFilterUpdate) {
            this._throttledFilterUpdate = this.throttle(() => {
                this.updateFilterResults();
            }, 300);
        }
        return this._throttledFilterUpdate;
    }

    /**
     * Update filter results via AJAX
     */
    updateFilterResults() {
        const formData = new FormData(document.querySelector('.post-filter-form'));
        const params = new URLSearchParams(formData).toString();
        
        // Show loading state
        this.showLoadingState();
        
        // TODO: Implement actual AJAX call
        console.log('Updating filters with params:', params);
        
        // Mock delay for demo
        setTimeout(() => {
            this.hideLoadingState();
        }, 1000);
    }

    /**
     * Show loading state
     */
    showLoadingState() {
        const postsContainer = document.querySelector('.posts-list');
        if (postsContainer) {
            postsContainer.classList.add('cp-opacity-50');
        }
    }

    /**
     * Hide loading state
     */
    hideLoadingState() {
        const postsContainer = document.querySelector('.posts-list');
        if (postsContainer) {
            postsContainer.classList.remove('cp-opacity-50');
        }
    }

    /**
     * Utility: Throttle function calls
     */
    throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

    /**
     * Utility: Debounce function calls
     */
    debounce(func, wait, immediate) {
        let timeout;
        return function() {
            const context = this, args = arguments;
            const later = function() {
                timeout = null;
                if (!immediate) func.apply(context, args);
            };
            const callNow = immediate && !timeout;
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
            if (callNow) func.apply(context, args);
        };
    }
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        new ContentPostsInteractions();
    });
} else {
    new ContentPostsInteractions();
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    .cp-animate-in {
        animation: cpFadeInUp 0.6s ease-out forwards;
    }
    
    @keyframes cpFadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .cp-carousel {
        overflow: hidden;
        position: relative;
    }
    
    .cp-parallax {
        will-change: transform;
    }
    
    @media (prefers-reduced-motion: reduce) {
        .cp-animate-in,
        .cp-parallax {
            animation: none !important;
            transform: none !important;
        }
    }
`;
document.head.appendChild(style);