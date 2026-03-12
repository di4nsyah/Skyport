/**
 * SKYPORT — Global App JS
 * Shared utilities and interactions
 */

(function () {
    'use strict';

    // Animate stats numbers on load
    function animateCounter(el) {
        const target = parseInt(el.textContent.replace(/,/g, ''));
        if (isNaN(target)) return;

        let current = 0;
        const step  = Math.ceil(target / 60);
        const timer = setInterval(() => {
            current += step;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            el.textContent = current.toLocaleString();
        }, 20);
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Animate stat counters
        document.querySelectorAll('.stat-number').forEach(el => {
            animateCounter(el);
        });

        // Active nav link highlight
        const currentPath = window.location.pathname;
        document.querySelectorAll('.nav-link').forEach(link => {
            if (link.getAttribute('href') === currentPath) {
                link.classList.add('active');
            }
        });
    });

})();