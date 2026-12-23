import { shortPolling } from '../shortPolling.js';
import { triggerRequestButtonError, handleRequestButtonClick } from '../requestButton.js';

const gameCode = window.location.pathname.match(new RegExp('^/jaipur/games/([A-Za-z0-9]+)/play$'))[1];

const takeButton = document.querySelector('.request-button[data-type="take"]');
const sellButton = document.querySelector('.request-button[data-type="sell"]');

takeButton.addEventListener('click', () => {
    const marketCardIndexes = [];
    const playerAreaCardIds = [];
    const clickedCards = document.querySelectorAll('.clicked-card');

    for (const clickedCard of clickedCards) {
        if (clickedCard.dataset.marketIndex !== undefined) {
            marketCardIndexes.push(Number(clickedCard.dataset.marketIndex));
        }

        else {
            playerAreaCardIds.push(Number(clickedCard.dataset.cardId));
        }
    }

    void handleRequestButtonClick(takeButton, `/jaipur/api/games/${gameCode}/take`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ marketCardIndexes, playerAreaCardIds })
    });
});

sellButton.addEventListener('click', () => {
    const clickedMarketCards = document.querySelectorAll('#market .clicked-card');

    /* Can't sell when market cards are selected */
    if (clickedMarketCards.length !== 0) {
        triggerRequestButtonError(sellButton);
        return;
    }

    const playerAreaCardIds = [];
    const clickedPlayerAreaCards = document.querySelectorAll('.hand .clicked-card, .herd .clicked-card');
    for (const clickedPlayerAreaCard of clickedPlayerAreaCards ) {
        playerAreaCardIds.push(Number(clickedPlayerAreaCard.dataset.cardId));
    }

    void handleRequestButtonClick(sellButton, `/jaipur/api/games/${gameCode}/sell`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ playerAreaCardIds })
    });
});

void shortPolling(gameCode);
