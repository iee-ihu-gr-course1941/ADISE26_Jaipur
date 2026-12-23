import { request } from './request.js';
import { shake } from './animations.js';

export function triggerRequestButtonError(requestButton) {
    requestButton.disabled = true;

    const errorSound = new Audio('sounds/error.wav');
    errorSound.volume = 0.5;
    errorSound.play().catch(() => {});

    const duration = 1000;
    shake(requestButton, duration);

    setTimeout(function () {
        requestButton.disabled = false;
    }, duration);
}

export async function handleRequestButtonClick(requestButton, url, options) {
    requestButton.disabled = true;
    const response = await request(url, options);

    if (response !== null) {
        requestButton.disabled = false;
        return;
    }

    triggerRequestButtonError(requestButton);
}
