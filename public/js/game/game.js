import { shortPolling } from '../network/short-polling.js';
import { triggerButtonRequestError, handleButtonRequest } from '../ui/button-request.js';
import { openConfirmationDialog } from '../ui/confirmation-dialog.js';
import { showErrorMessage } from '../ui/error-message.js';

const gameCode = window.location.pathname.match(new RegExp('^/jaipur/games/([A-Za-z0-9]+)/play$'))[1];

// Redirect the user to the main menu if the game code in the url doesn't exist or if the game hasn't started yet, otherwise
// start short polling. A plain fetch is used instead of request.js because the status code is needed
async function startGame() {
    const gameResponse = await fetch(`/jaipur/api/games/${gameCode}`, {
        headers: { 'Accept': 'application/json' }
    }).catch(() => null);

    if (gameResponse?.status === 404) {
        window.location.replace('/jaipur/');
        return;
    }

    if (gameResponse?.ok) {
        const game = await gameResponse.json();

        if (!game.state.round_state) {
            window.location.replace('/jaipur/');
            return;
        }
    }

    void shortPolling(gameCode);
}

void startGame();


const takeButton = document.querySelector('.button[data-type="take"]');
const sellButton = document.querySelector('.button[data-type="sell"]');
const homeButton = document.querySelector('.button[data-type="home"]');
const forfeitButton = document.querySelector('.button[data-type="forfeit"]');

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

    if (marketCardIndexes.length === 0) {
        showErrorMessage('No market cards selected');
    }

    void handleButtonRequest(takeButton, `/jaipur/api/games/${gameCode}/take`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ marketCardIndexes: marketCardIndexes, playerAreaCardIds: playerAreaCardIds })
    });
});

sellButton.addEventListener('click', async () => {
    const clickedMarketCards = document.querySelectorAll('#market .clicked-card');

    // Can't sell when market cards are selected
    if (clickedMarketCards.length !== 0) {
        showErrorMessage('Deselect the market cards before selling');
        triggerButtonRequestError(sellButton);
        return;
    }

    const playerAreaCardIds = [];
    const clickedPlayerAreaCards = document.querySelectorAll('.hand .clicked-card, .herd .clicked-card');
    for (const clickedPlayerAreaCard of clickedPlayerAreaCards ) {
        playerAreaCardIds.push(Number(clickedPlayerAreaCard.dataset.cardId));
    }

    if (playerAreaCardIds.length === 0) {
        showErrorMessage('No player cards selected');
    }

    const game = await handleButtonRequest(sellButton, `/jaipur/api/games/${gameCode}/sell`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ playerAreaCardIds: playerAreaCardIds })
    });

    if (!game) {
        return;
    }

    const earnedBonusTokenValue = game.earned_bonus_token_value;
    if (earnedBonusTokenValue) {
        const specialRow = document.querySelector('.special-row');
        const earnedRupeesDisappearingMessage = document.createElement('div');
        earnedRupeesDisappearingMessage.className = 'disappearing-message';
        earnedRupeesDisappearingMessage.textContent = `+${earnedBonusTokenValue} ${earnedBonusTokenValue === 1 ? 'rupee' : 'rupees'}`;
        specialRow.append(earnedRupeesDisappearingMessage);
        earnedRupeesDisappearingMessage.addEventListener('animationend', () => earnedRupeesDisappearingMessage.remove());
    }
});

homeButton.addEventListener('click', async () => {
    if (await openConfirmationDialog('Head back to the home screen?', 'Confirm')) {
        window.location.assign('./');
    }
});

forfeitButton.addEventListener('click', async () => {
    if (!await openConfirmationDialog('<span class="danger-text">Forfeit</span> this game and end the match?', 'Forfeit')) {
        return;
    }

    await handleButtonRequest(forfeitButton, `/jaipur/api/games/${gameCode}/forfeit`, {
        method: 'POST',
        headers: { 'Accept': 'application/json' }
    });
});
