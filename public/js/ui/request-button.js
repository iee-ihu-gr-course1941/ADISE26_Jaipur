import { request } from '../network/request.js';

export function triggerRequestButtonError(requestButton) {
    requestButton.disabled = true;
    requestButton.classList.add('shake');

    const errorSound = new Audio('sounds/error.mp3');
    errorSound.volume = 0.5;
    errorSound.play().catch(() => {});

    setTimeout(() => {
        requestButton.disabled = false;
        requestButton.classList.remove('shake');
    }, 1000);
}

export async function handleRequestButtonClick(requestButton, url, options) {
    requestButton.disabled = true;
    const response = await request(url, options);

    if (response !== null) {
        requestButton.disabled = false;
        return response.json();
    }

    triggerRequestButtonError(requestButton);
    return null;
}
