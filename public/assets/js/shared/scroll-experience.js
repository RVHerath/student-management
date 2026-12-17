document.addEventListener('DOMContentLoaded', function () {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const progress = document.createElement('div');
    progress.className = 'page-scroll-progress';
    progress.setAttribute('aria-hidden', 'true');
    document.body.appendChild(progress);

    const backToTop = document.createElement('button');
    backToTop.type = 'button';
    backToTop.className = 'back-to-top';
    backToTop.setAttribute('aria-label', 'Back to top');
    backToTop.innerHTML = '<span aria-hidden="true">↑</span>';
    document.body.appendChild(backToTop);

    let ticking = false;

    function updateScrollUI() {
        const scrollableHeight = document.documentElement.scrollHeight - window.innerHeight;
        const scrollProgress = scrollableHeight > 0 ? window.scrollY / scrollableHeight : 0;
        progress.style.transform = `scaleX(${Math.min(1, Math.max(0, scrollProgress))})`;
        backToTop.classList.toggle('is-visible', window.scrollY > 420);
        ticking = false;
    }

    window.addEventListener('scroll', function () {
        if (!ticking) {
            window.requestAnimationFrame(updateScrollUI);
            ticking = true;
        }
    }, { passive: true });

    window.addEventListener('resize', updateScrollUI);
    updateScrollUI();

    backToTop.addEventListener('click', function () {
        window.scrollTo({
            top: 0,
            behavior: reducedMotion ? 'auto' : 'smooth'
        });
    });

    const revealCards = document.querySelectorAll('.analytics-card');
    if (!reducedMotion && 'IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in-view');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        revealCards.forEach(function (card, index) {
            card.classList.add('scroll-reveal');
            card.style.setProperty('--reveal-delay', `${Math.min(index * 90, 270)}ms`);
            revealObserver.observe(card);
        });
    }

    if (!reducedMotion && window.matchMedia('(pointer: fine)').matches) {
        document.querySelectorAll('.analytics-card').forEach(function (card) {
            card.addEventListener('pointermove', function (event) {
                const bounds = card.getBoundingClientRect();
                const x = (event.clientX - bounds.left) / bounds.width - 0.5;
                const y = (event.clientY - bounds.top) / bounds.height - 0.5;
                card.style.setProperty('--tilt-x', `${y * -2.4}deg`);
                card.style.setProperty('--tilt-y', `${x * 2.4}deg`);
                card.classList.add('is-tilting');
            });

            card.addEventListener('pointerleave', function () {
                card.classList.remove('is-tilting');
            });
        });
    }
});
