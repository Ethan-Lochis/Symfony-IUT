/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */

document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('app-confirm-dialog');
    const messageEl = document.getElementById('app-confirm-message');
    const cancelBtn = document.getElementById('app-confirm-cancel');
    const confirmBtn = document.getElementById('app-confirm-submit');
    let pendingForm = null;

    if (dialog && messageEl && cancelBtn && confirmBtn) {
        document.addEventListener('submit', (event) => {
            const form = event.target.closest('form[data-confirm]');
            if (!form || form.dataset.confirmed === '1') {
                return;
            }

            event.preventDefault();
            pendingForm = form;
            messageEl.textContent = form.dataset.confirm || 'Confirmer cette action ?';
            dialog.showModal();
            confirmBtn.focus();
        });

        cancelBtn.addEventListener('click', () => {
            pendingForm = null;
            dialog.close();
        });

        confirmBtn.addEventListener('click', () => {
            if (pendingForm) {
                const formToSubmit = pendingForm;
                pendingForm = null;
                formToSubmit.dataset.confirmed = '1';
                dialog.close();
                formToSubmit.submit();
            }
        });

        dialog.addEventListener('cancel', () => {
            pendingForm = null;
        });
    }
});

window.showAppToast = (message, type = 'error') => {
    const container = document.getElementById('app-toast-container');
    if (!container) {
        return;
    }

    const toast = document.createElement('div');
    toast.className = `app-toast app-toast-${type}`;
    toast.setAttribute('role', 'status');
    toast.textContent = message;
    container.appendChild(toast);

    window.setTimeout(() => {
        toast.remove();
    }, 5000);
};
