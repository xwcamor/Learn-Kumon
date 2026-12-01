document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('#helpSearch');
    const feedback = document.querySelector('#helpSearchFeedback');
    const empty = document.querySelector('#helpNoResults');
    const sections = [...document.querySelectorAll('[data-help-section]')];
    const links = [...document.querySelectorAll('.help-index-v2 a[href^="#"]')];
    if (!search || !sections.length) return;

    const normalize = value => value.toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
    const filter = () => {
        const query = normalize(search.value);
        let visible = 0;
        sections.forEach(section => {
            const match = !query || normalize(section.innerText).includes(query);
            section.hidden = !match;
            if (match) visible++;
        });
        links.forEach(link => {
            const target = document.querySelector(link.getAttribute('href'));
            link.hidden = Boolean(query) && (!target || target.hidden);
        });
        if (empty) empty.hidden = visible !== 0;
        if (feedback) feedback.textContent = query
            ? visible + (visible === 1 ? ' guía encontrada' : ' guías encontradas') + ' para “' + search.value.trim() + '”.'
            : 'Mostrando todas las guías.';
    };

    search.addEventListener('input', filter);
    document.addEventListener('keydown', event => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            search.focus();
            search.select();
        }
        if (event.key === 'Escape' && document.activeElement === search) {
            search.value = '';
            filter();
            search.blur();
        }
    });
    links.forEach(link => link.addEventListener('click', () => {
        links.forEach(item => item.classList.remove('is-active'));
        link.classList.add('is-active');
    }));
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            const visibleEntry = entries.filter(entry => entry.isIntersecting)
                .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
            if (!visibleEntry) return;
            links.forEach(link => link.classList.toggle('is-active',
                link.getAttribute('href') === '#' + visibleEntry.target.id));
        }, { rootMargin: '-15% 0px -70% 0px', threshold: [0, 0.2, 0.5] });
        sections.forEach(section => observer.observe(section));
    }
});
