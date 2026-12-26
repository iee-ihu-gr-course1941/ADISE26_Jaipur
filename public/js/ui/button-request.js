import { request } from '../network/request.js';

export function triggerButtonRequestError(button) {
    button.disabled = true;
    button.classList.add('shake');

    const errorSound = new Audio('sounds/error.mp3');
    errorSound.volume = 0.5;
    errorSound.play().catch(() => {});

    setTimeout(() => {
        button.disabled = false;
        button.classList.remove('shake');
    }, 1000);
}

export async function handleButtonRequest(button, url, options) {
    button.disabled = true;
    const response = await request(url, options);

    if (response !== null) {
        button.disabled = false;
        return response.json();
    }

    triggerButtonRequestError(button);
    return null;
}
