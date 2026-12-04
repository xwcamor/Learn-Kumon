import './room';
import './help';
import '../css/experience.css';
import '../css/dashboard-redesign.css';

// Progressive, lightweight entrance effects. The interface remains fully visible
// when JavaScript or IntersectionObserver is unavailable.
(() => {
    const root = document.documentElement;
    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    if (reducedMotion) return;

    const selectors = [
        '.workspace-heading',
        '.stats-grid > *',
        '.dashboard-actions > *',
        '.feature-strip > *',
        '.workspace-panel',
        '.quiz-card',
        '.question-row',
        '.room-grid > *',
        '.public-room-card',
        '.exam-results-table-wrap',
        '.profile-layout > *'
    ];

    const elements = [...new Set(selectors.flatMap((selector) => [...document.querySelectorAll(selector)]))];
    if (!elements.length || !('IntersectionObserver' in window)) return;

    root.classList.add('motion-ready');

    elements.forEach((element, index) => {
        element.classList.add('motion-reveal');
        element.style.setProperty('--motion-index', String(Math.min(index % 6, 5)));
    });

    const observer = new IntersectionObserver((entries, currentObserver) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('motion-visible');
            currentObserver.unobserve(entry.target);
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

    elements.forEach((element) => observer.observe(element));
})();
