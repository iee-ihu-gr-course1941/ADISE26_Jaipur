import { shortPolling } from '../network/short-polling.js';
import { triggerRequestButtonError, handleRequestButtonClick } from '../ui/request-button.js';

const gameCode = window.location.pathname.match(new RegExp('^/jaipur/games/([A-Za-z0-9]+)/play$'))[1];

const takeButton = document.querySelector('.request-button[data-type="take"]');
const sellButton = document.querySelector('.request-button[data-type="sell"]');

takeButton.addEventListener('click', async () => {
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

sellButton.addEventListener('click', async () => {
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

    const game = await handleRequestButtonClick(sellButton, `/jaipur/api/games/${gameCode}/sell`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ playerAreaCardIds })
    });

    if (!game) {
        return;
    }

    const earnedBonusTokenValue = game.earned_bonus_token_value;
    if (earnedBonusTokenValue) {
        const specialRow = document.querySelector('.special-row');
        const earnedRupeesDisappearingMessage = document.createElement('div');
        earnedRupeesDisappearingMessage.className = 'disappearing-message';
        earnedRupeesDisappearingMessage.textContent = `+${earnedBonusTokenValue} rupees`;
        specialRow.append(earnedRupeesDisappearingMessage);
        earnedRupeesDisappearingMessage.addEventListener('animationend', () => earnedRupeesDisappearingMessage.remove());
    }
});

void shortPolling(gameCode);
