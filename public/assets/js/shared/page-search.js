document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('dashboardPageSearch');
    const input = document.getElementById('dashboardPageSearchInput');
    const results = document.getElementById('dashboardPageSearchResults');

    if (!form || !input || !results) return;

    function closeResults() {
        results.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    }

    function showMessage(message) {
        const item = document.createElement('p');
        item.setAttribute('role', 'status');
        item.textContent = message;
        results.append(item);
        results.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        results.replaceChildren();

        const query = input.value.trim().replace(/\s+/g, ' ').toLocaleLowerCase();
        if (!query) {
            showMessage('Enter a page name to search.');
            input.focus();
            return;
        }

        const matchingLinks = Array.from(document.querySelectorAll('.sidebar-nav a[href]'))
            .map(function (link) {
                return {
                    label: link.textContent.trim().replace(/\s+/g, ' '),
                    href: link.href
                };
            })
            .filter(function (link) {
                return link.label.toLocaleLowerCase().includes(query);
            })
            .sort(function (first, second) {
                const firstLabel = first.label.toLocaleLowerCase();
                const secondLabel = second.label.toLocaleLowerCase();
                const firstRank = firstLabel === query ? 0 : (firstLabel.startsWith(query) ? 1 : 2);
                const secondRank = secondLabel === query ? 0 : (secondLabel.startsWith(query) ? 1 : 2);

                return firstRank - secondRank || first.label.localeCompare(second.label);
            });

        if (matchingLinks.length === 0) {
            showMessage('No matching pages found. Try another name.');
            return;
        }

        const exactMatch = matchingLinks.find(function (link) {
            return link.label.toLocaleLowerCase() === query;
        });

        if (exactMatch || matchingLinks.length === 1) {
            window.location.assign((exactMatch || matchingLinks[0]).href);
            return;
        }

        matchingLinks.slice(0, 8).forEach(function (match) {
            const link = document.createElement('a');
            link.href = match.href;
            link.textContent = match.label;
            results.append(link);
        });
        results.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    });

    input.addEventListener('input', closeResults);

    document.addEventListener('click', function (event) {
        if (!form.contains(event.target)) closeResults();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeResults();
    });
});
