/**
 * Public Scripts
 *
 * @package Lottery_Results
 */

(function($) {
    'use strict';

    /**
     * Initialize date inputs with simple date formatting
     */
    function initDateInputs() {
        $('.lr-date-input').on('input', function() {
            var value = $(this).val();
            // Remove non-numeric characters except dashes
            value = value.replace(/[^\d-]/g, '');
            
            // Auto-add dashes for date format
            if (value.length === 2 && !value.includes('-')) {
                value = value + '-';
            } else if (value.length === 5 && value.split('-').length === 2) {
                value = value + '-';
            }
            
            // Limit length
            if (value.length > 10) {
                value = value.substring(0, 10);
            }
            
            $(this).val(value);
        });
    }

    /**
     * Initialize lottery filter auto-submit
     */
    function initLotteryFilter() {
        $('.lr-lottery-filter').on('change', function() {
            $(this).closest('form').submit();
        });
    }

    /**
     * Initialize smooth scroll to results after pagination
     */
    function initSmoothScroll() {
        // Check if we came from a pagination link
        if (window.location.search.includes('lr_page')) {
            var $wrapper = $('.lr-table-wrapper').first();
            if ($wrapper.length) {
                $('html, body').animate({
                    scrollTop: $wrapper.offset().top - 50
                }, 300);
            }
        }
    }

    /**
     * Initialize refresh functionality
     */
    function initRefresh() {
        $('.lr-refresh-button').on('click', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $icon = $btn.find('.lr-refresh-icon');
            
            // Add spinning animation
            $icon.css('animation', 'lrSpin 0.5s linear');
            
            // Reload without cache
            setTimeout(function() {
                window.location.reload(true);
            }, 300);
        });
    }

    /**
     * Add animation delay to balls
     */
    function initBallAnimations() {
        $('.lr-lottery-balls').each(function() {
            var $balls = $(this).find('.lr-ball.lr-animate');
            $balls.each(function(index) {
                $(this).css('animation-delay', (index * 0.1) + 's');
            });
        });
    }

    /**
     * Handle form submission loading state
     */
    function initFormLoading() {
        $('.lr-search-form form').on('submit', function() {
            var $btn = $(this).find('.lr-search-button');
            $btn.prop('disabled', true).css('opacity', '0.7');
        });
    }

    /**
     * Initialize keyboard navigation for pagination
     */
    function initKeyboardNav() {
        $(document).on('keydown', function(e) {
            // Only when not focused on an input
            if ($(document.activeElement).is('input, textarea, select')) {
                return;
            }
            
            var $pagination = $('.lr-pagination').first();
            if (!$pagination.length) return;
            
            var $current = $pagination.find('.lr-page-current');
            
            // Left arrow - previous page
            if (e.keyCode === 37) {
                var $prev = $current.prev('.lr-page-link');
                if ($prev.length) {
                    window.location.href = $prev.attr('href');
                }
            }
            
            // Right arrow - next page
            if (e.keyCode === 39) {
                var $next = $current.next('.lr-page-link');
                if ($next.length) {
                    window.location.href = $next.attr('href');
                }
            }
        });
    }

    /**
     * Document ready
     */
    $(document).ready(function() {
        initDateInputs();
        initLotteryFilter();
        initSmoothScroll();
        initRefresh();
        initBallAnimations();
        initFormLoading();
        initKeyboardNav();
    });

})(jQuery);
