const ALLOWED_STATUSES = ['backlog', 'in_progress', 'completed', 'abandoned'];

document.addEventListener('DOMContentLoaded', () => {
    const gamesContainer = document.getElementById('games-container');
    const loader = document.getElementById('infinite-scroll-loader');
    const endMarker = document.getElementById('infinite-scroll-end');

    if (!gamesContainer) {
        return;
    }

    let currentPage = Number.parseInt(gamesContainer.dataset.page || '1', 10);
    const totalPages = Number.parseInt(gamesContainer.dataset.totalPages || '1', 10);
    let hasMore = gamesContainer.dataset.hasMore === '1';
    const searchQuery = gamesContainer.dataset.search || '';
    const fetchUrl = gamesContainer.dataset.fetchUrl || window.location.pathname;
    let isLoading = false;

    gamesContainer.addEventListener('submit', async (event) => {
        const form = event.target.closest('.js-game-toggle-form');
        if (!form) {
            return;
        }

        event.preventDefault();

        const submitBtn = form.querySelector('button[type="submit"]');
        const card = form.closest('.game-card');
        if (submitBtn) {
            submitBtn.disabled = true;
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Erreur lors de la mise à jour de la bibliothèque.');
            }

            if (data.inLibrary) {
                const statusPill = document.createElement('div');
                statusPill.className = 'library-status-pill';

                const statusWrap = document.createElement('span');
                const dot = document.createElement('span');
                const statusKey = ALLOWED_STATUSES.includes(data.status) ? data.status : 'backlog';
                dot.className = `status-dot status-${statusKey}`;
                statusWrap.appendChild(dot);
                statusWrap.appendChild(document.createTextNode(` ${data.statusLabel || 'À faire'}`));

                const profileNote = document.createElement('span');
                profileNote.style.fontSize = '0.75rem';
                profileNote.style.color = 'var(--text-muted)';
                profileNote.textContent = 'Dans votre profil';

                statusPill.appendChild(statusWrap);
                statusPill.appendChild(profileNote);
                form.replaceWith(statusPill);

                const badgeGroup = card ? card.querySelector('.game-badge-group') : null;
                if (badgeGroup && !badgeGroup.querySelector('.game-badge-in-library')) {
                    const badge = document.createElement('span');
                    badge.className = 'game-badge game-badge-in-library';
                    badge.title = 'Présent dans votre bibliothèque';
                    badge.innerHTML = '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> Possédé';
                    badgeGroup.prepend(badge);
                }
            }
        } catch (error) {
            console.error("Erreur lors de l'ajout à la bibliothèque:", error);
            if (submitBtn) {
                submitBtn.disabled = false;
            }
            const errorMessage = error.message || 'Impossible de mettre à jour votre bibliothèque.';
            if (typeof window.showAppToast === 'function') {
                window.showAppToast(errorMessage, 'error');
            }
        }
    });

    if (!loader || !hasMore) {
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        const firstEntry = entries[0];
        if (firstEntry.isIntersecting && !isLoading && hasMore) {
            loadMoreGames();
        }
    }, {
        rootMargin: '250px',
        threshold: 0.05,
    });

    observer.observe(loader);

    async function loadMoreGames() {
        if (isLoading || !hasMore) {
            return;
        }

        isLoading = true;
        const nextPage = currentPage + 1;

        try {
            const url = new URL(fetchUrl, window.location.origin);
            url.searchParams.set('page', String(nextPage));
            url.searchParams.set('ajax', '1');
            if (searchQuery) {
                url.searchParams.set('q', searchQuery);
            }

            const response = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error(`Erreur réseau: ${response.status}`);
            }

            const html = await response.text();
            currentPage = nextPage;
            if (html.trim().length > 0) {
                gamesContainer.insertAdjacentHTML('beforeend', html);
            }

            if (currentPage >= totalPages) {
                hasMore = false;
                loader.style.display = 'none';
                if (endMarker) {
                    endMarker.style.display = 'block';
                }
                observer.unobserve(loader);
            }
        } catch (error) {
            console.error('Erreur lors du chargement des jeux:', error);
            loader.replaceChildren();
            const errSpan = document.createElement('span');
            errSpan.style.color = 'var(--danger-text, #f87171)';
            errSpan.textContent = 'Erreur de connexion. Faites défiler pour réessayer.';
            loader.appendChild(errSpan);
        } finally {
            isLoading = false;
        }
    }
});
