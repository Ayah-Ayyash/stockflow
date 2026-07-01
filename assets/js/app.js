document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || 'هل أنت متأكد من تنفيذ العملية؟')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.auto-dismiss').forEach((element) => {
        window.setTimeout(() => element.remove(), 5000);
    });
});
