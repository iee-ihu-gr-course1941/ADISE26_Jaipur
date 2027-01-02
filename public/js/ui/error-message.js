import { createElement } from '../lib/create-element.js';

export function showErrorMessage(text) {
    document.querySelector('.error-message')?.remove(); // Don't stack error messages

    const message = createElement('div', 'error-message', text);
    message.setAttribute('role', 'alert');
    message.addEventListener('animationend', () => message.remove());
    document.body.append(message);
}
