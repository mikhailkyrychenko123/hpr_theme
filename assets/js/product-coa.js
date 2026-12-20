document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-coa-open]');
    if (trigger) {
        const dialog = document.getElementById(trigger.dataset.coaOpen);
        if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
    }
    if (event.target instanceof HTMLDialogElement) event.target.close();
});
