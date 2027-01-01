import { generateCsrfToken } from '../controllers/csrf_protection_controller.js';

// fetch() fires no submit event, so the token and its cookie are made here.
export default function csrfFormData(token) {
    const form = document.createElement('form');
    const field = document.createElement('input');
    field.type = 'hidden';
    field.name = '_csrf_token';
    field.defaultValue = token ?? '';
    form.append(field);
    generateCsrfToken(form);

    return new FormData(form);
}
