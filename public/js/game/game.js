import { shortPolling } from '../shortPolling.js';
import {handleRequestButtonClick } from '../requestButton.js';

const takeButton = document.querySelector(`.request-button[data-type='take']`);
const sellButton = document.querySelector(`.request-button[data-type='sell']`);

takeButton.addEventListener('click', () => handleRequestButtonClick(takeButton, '/jaipur/games/UST6/take', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }
}));

sellButton.addEventListener('click', () => handleRequestButtonClick(sellButton, '/jaipur/games/UST6/sell', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }
}));

shortPolling('UST6');
