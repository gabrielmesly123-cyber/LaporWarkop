document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('submission-form');
    if (!form) return;

    form.addEventListener('submit', (event) => {
        const title = form.elements.title;
        const message = form.elements.message;
        title.value = title.value.trim();
        message.value = message.value.trim();

        if (!form.checkValidity() || message.value.length < 10) {
            event.preventDefault();
            event.stopPropagation();
            form.classList.add('was-validated');
            if (message.value.length < 10) message.setCustomValidity('Enter at least 10 characters.');
        } else {
            message.setCustomValidity('');
        }
    });

    form.elements.message.addEventListener('input', (event) => event.currentTarget.setCustomValidity(''));
});
