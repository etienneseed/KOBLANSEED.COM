/**
 * Show/hide toggle for password fields rendered by <x-form.password>.
 */
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');

    if (!toggle) {
        return;
    }

    const input = document.getElementById(toggle.dataset.passwordToggle);

    if (!input) {
        return;
    }

    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';

    toggle.setAttribute('aria-pressed', String(reveal));
    toggle.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');

    const icon = toggle.querySelector('.bi');
    icon?.classList.toggle('bi-eye', !reveal);
    icon?.classList.toggle('bi-eye-slash', reveal);
});

/**
 * Photo lightbox: buttons with data-lightbox-src open the larger image in #mediaLightbox.
 */
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-lightbox-src]');
    const modalElement = document.getElementById('mediaLightbox');

    if (!trigger || !modalElement || !window.bootstrap) {
        return;
    }

    const image = modalElement.querySelector('.lightbox-image');
    image.src = trigger.dataset.lightboxSrc;
    image.alt = trigger.dataset.lightboxTitle || '';
    modalElement.querySelector('.modal-title').textContent = trigger.dataset.lightboxTitle || '';

    window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
});

/**
 * Ask for confirmation before submitting forms with data-confirm (e.g. delete).
 */
document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

const formatSize = (bytes) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.ceil(bytes / 1024)} KB`);

const titleFromFilename = (name) => name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim().slice(0, 255);

const createElement = (tag, attributes = {}, text = '') => {
    const element = document.createElement(tag);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
    element.textContent = text;

    return element;
};

/**
 * Photo previews: one card per selected file with its own title and description fields.
 * Field order matches the file order, so titles[i] belongs to photos[i]. The server re-validates everything.
 */
document.querySelectorAll('[data-photo-input]').forEach((input) => {
    const container = input.form.querySelector('[data-photo-previews]');
    const maxFiles = Number(input.dataset.maxFiles);
    const maxBytes = Number(input.dataset.maxKb) * 1024;
    const allowed = ['image/jpeg', 'image/png', 'image/webp'];
    const descriptionRequired = input.hasAttribute('data-description-required');

    input.addEventListener('change', () => {
        container.querySelectorAll('img').forEach((img) => URL.revokeObjectURL(img.src));
        container.replaceChildren();

        if (input.files.length > maxFiles) {
            container.append(createElement('div', { class: 'col-12 text-danger small' }, `You can upload at most ${maxFiles} photos at a time.`));
        }

        Array.from(input.files).forEach((file, index) => {
            const column = createElement('div', { class: 'col-12 col-md-6 col-xl-4 photo-preview' });
            const card = createElement('div', { class: 'border rounded p-2 h-100' });

            if (allowed.includes(file.type)) {
                card.append(createElement('img', { src: URL.createObjectURL(file), alt: `Preview of ${file.name}` }));
            }

            card.append(createElement('div', { class: 'small text-muted text-truncate mt-2' }, `${file.name} · ${formatSize(file.size)}`));

            if (!allowed.includes(file.type)) {
                card.append(createElement('div', { class: 'small text-danger' }, 'Only JPG, PNG and WEBP images are allowed.'));
            } else if (file.size > maxBytes) {
                card.append(createElement('div', { class: 'small text-danger' }, `This photo is larger than ${formatSize(maxBytes)}.`));
            }

            const titleId = `photo-title-${index}`;
            card.append(createElement('label', { class: 'form-label small mt-2 mb-1', for: titleId }, 'Title'));
            const title = createElement('input', { type: 'text', class: 'form-control form-control-sm', id: titleId, name: 'titles[]', maxlength: '255' });
            title.value = titleFromFilename(file.name);
            card.append(title);

            const descriptionId = `photo-description-${index}`;
            card.append(createElement('label', { class: 'form-label small mt-2 mb-1', for: descriptionId }, descriptionRequired ? 'Description' : 'Description (optional)'));
            const description = createElement('textarea', {
                class: 'form-control form-control-sm',
                id: descriptionId,
                name: 'descriptions[]',
                rows: '3',
                maxlength: input.dataset.descriptionMax,
                placeholder: 'Write a description about this photo or video...',
            });
            description.required = descriptionRequired;
            card.append(description);

            column.append(card);
            container.append(column);
        });
    });
});

/**
 * Video preview before upload.
 */
document.querySelectorAll('[data-video-input]').forEach((input) => {
    const preview = input.form.querySelector('[data-video-preview]');
    const warning = input.form.querySelector('[data-file-warning]');
    const title = input.form.querySelector('[name="title"]');
    const maxBytes = Number(input.dataset.maxKb) * 1024;

    input.addEventListener('change', () => {
        const file = input.files[0];

        if (preview.src) {
            URL.revokeObjectURL(preview.src);
        }

        warning.textContent = '';
        preview.classList.toggle('d-none', !file);

        if (!file) {
            preview.removeAttribute('src');
            return;
        }

        if (!['video/mp4', 'video/webm'].includes(file.type)) {
            warning.textContent = 'Only MP4 and WEBM videos are allowed.';
        } else if (file.size > maxBytes) {
            warning.textContent = `This video is larger than ${formatSize(maxBytes)}.`;
        }

        preview.src = URL.createObjectURL(file);

        if (title && !title.value) {
            title.value = titleFromFilename(file.name);
        }
    });
});

/**
 * Send upload forms with XMLHttpRequest to show progress. Without JavaScript they submit normally.
 */
document.querySelectorAll('[data-upload-form]').forEach((form) => {
    const progress = form.querySelector('[data-upload-progress]');
    const bar = progress.querySelector('.progress-bar');
    const percent = progress.querySelector('[data-upload-percent]');
    const errors = form.querySelector('[data-upload-errors]');
    const submit = form.querySelector('[type="submit"]');

    const showErrors = (messages) => {
        errors.replaceChildren(createElement('div', { class: 'fw-semibold mb-1' }, 'The upload failed:'));
        const list = createElement('ul', { class: 'mb-0 ps-3' });
        messages.forEach((message) => list.append(createElement('li', {}, message)));
        errors.append(list);
        errors.classList.remove('d-none');
        progress.classList.add('d-none');
        submit.disabled = false;
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();

        const request = new XMLHttpRequest();
        request.open('POST', form.action);
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        request.upload.addEventListener('progress', (progressEvent) => {
            if (progressEvent.lengthComputable) {
                const value = Math.round((progressEvent.loaded / progressEvent.total) * 100);
                bar.style.width = `${value}%`;
                percent.textContent = `${value}%`;
                progress.querySelector('.progress').setAttribute('aria-valuenow', String(value));
            }
        });

        request.addEventListener('load', () => {
            let body = {};

            try {
                body = JSON.parse(request.responseText);
            } catch {
                // Non-JSON error pages are handled by status below.
            }

            if (request.status >= 200 && request.status < 300 && body.redirect) {
                window.location.assign(body.redirect);
            } else if (request.status === 422) {
                showErrors(Object.values(body.errors || {}).flat());
            } else if (request.status === 413) {
                showErrors(['The upload is larger than the server allows. Try fewer or smaller files.']);
            } else if (request.status === 429) {
                showErrors(['You are uploading too quickly. Please wait a minute and try again.']);
            } else if (request.status === 419) {
                showErrors(['Your session expired. Reload the page and try again.']);
            } else {
                showErrors(['Something went wrong. Please try again.']);
            }
        });

        request.addEventListener('error', () => showErrors(['The connection was lost. Please try again.']));

        errors.classList.add('d-none');
        bar.style.width = '0%';
        percent.textContent = '0%';
        progress.classList.remove('d-none');
        submit.disabled = true;

        request.send(new FormData(form));
    });
});
