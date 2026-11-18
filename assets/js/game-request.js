const initGameRequests = () => {
    // 1. Gestion de la modale de proposition
    const modal = document.getElementById('modal-new-request');
    const openBtn = document.getElementById('btn-open-modal');
    const emptyOpenBtn = document.getElementById('btn-open-modal-empty');
    const closeBtn = document.getElementById('btn-close-modal');
    const cancelBtn = document.getElementById('btn-cancel-modal');

    if (modal && openBtn) {
        const openModal = () => modal.classList.add('open');
        const closeModal = () => modal.classList.remove('open');

        openBtn.addEventListener('click', openModal);
        if (emptyOpenBtn) {
            emptyOpenBtn.addEventListener('click', openModal);
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }
        if (cancelBtn) {
            cancelBtn.addEventListener('click', closeModal);
        }

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('open')) {
                closeModal();
            }
        });

        if (modal.dataset.openModal === 'true') {
            openModal();
        }
    }

    // 2. Gestion asynchrone des upvotes (AJAX)
    document.querySelectorAll('.vote-form').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const button = form.querySelector('.btn-upvote');
            const countElem = form.querySelector('.upvote-count');
            const formData = new FormData(form);

            button.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });

                const data = await response.json().catch(() => null);

                if (response.ok && data && data.success) {
                    countElem.textContent = data.upvotesCount;
                    if (data.isUpvoted) {
                        button.classList.add('active');
                        button.title = 'Retirer mon vote';
                    } else {
                        button.classList.remove('active');
                        button.title = 'Voter pour ce jeu';
                    }
                } else {
                    window.location.reload();
                }
            } catch (err) {
                console.error('Erreur lors du vote:', err);
                form.submit();
            } finally {
                button.disabled = false;
            }
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initGameRequests);
} else {
    initGameRequests();
}
