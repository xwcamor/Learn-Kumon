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

// Dropdown navigation: close on outside click, Escape, navigation, or when
// another dropdown opens. Native <details> continues to handle its own toggle.
(() => {
    const dropdowns = [...document.querySelectorAll('.nav-dropdown, .account-dropdown')];
    if (!dropdowns.length) return;

    const closeOtherDropdowns = (current) => {
        dropdowns.forEach((dropdown) => {
            if (dropdown !== current && dropdown.open) dropdown.open = false;
        });
    };

    dropdowns.forEach((dropdown) => {
        dropdown.addEventListener('toggle', () => {
            if (dropdown.open) closeOtherDropdowns(dropdown);
        });

        dropdown.addEventListener('click', (event) => {
            if (event.target.closest('.nav-dropdown-menu a, .account-dropdown-menu a')) {
                dropdown.open = false;
            }
        });
    });

    document.addEventListener('pointerdown', (event) => {
        if (!(event.target instanceof Element)) return;

        dropdowns.forEach((dropdown) => {
            if (dropdown.open && !dropdown.contains(event.target)) {
                dropdown.open = false;
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        const activeDropdown = dropdowns.find((dropdown) => dropdown.open);
        dropdowns.forEach((dropdown) => { dropdown.open = false; });
        activeDropdown?.querySelector(':scope > summary')?.focus();
    });
})();
