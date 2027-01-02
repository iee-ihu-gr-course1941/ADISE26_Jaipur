import { createElement } from '../lib/create-element.js'
import { request } from '../network/request.js';
import { pauseMusic, resumeMusic } from '../ui/music.js';

let lastStatus = null;
export let isBoardFrozen = false;

function createOverlay(parent, className, ...children) {
    const overlay = createElement('div', className, ...children);
    parent.append(overlay);
    return overlay;
}

function createHeading(title, tiebreaker) {
    const heading = createElement('div', 'overlay-heading', createElement('div', 'overlay-title', title));

    if (tiebreaker) {
        heading.append(createElement('div', 'overlay-subtitle', `Tiebreaker: ${tiebreaker}`));
    }

    return heading;
}

function showContinueButton(currentUserPlayerId, overlay) {
    const actionGroup = document.querySelector('.action-group');
    const takeButton = actionGroup.querySelector('.button[data-type="take"]');
    const sellButton = actionGroup.querySelector('.button[data-type="sell"]');
    const continueButton = actionGroup.querySelector('.button[data-type="continue"]');
    const isSpectator = currentUserPlayerId === 0;

    actionGroup.hidden = false; // Normally hidden for spectators
    takeButton.hidden = sellButton.hidden = true;
    continueButton.hidden = false;

    continueButton.addEventListener('click', () => {
        overlay.remove();
        actionGroup.hidden = isSpectator;
        takeButton.hidden = sellButton.hidden = false;
        continueButton.hidden = true;
        isBoardFrozen = false;

        if (!isSpectator) {
            const gameCode = window.location.pathname.match(new RegExp('^/jaipur/games/([A-Za-z0-9]+)/play$'))[1];

            void request(`/jaipur/api/games/${gameCode}/new-round`, {
                method: 'POST',
                headers: { 'Accept': 'application/json' }
            });
        }
    }, { once: true }); // Automatically remove the listener after a click
}

function playWinSound() {
    const winSound = new Audio('sounds/win.mp3');
    winSound.volume = 0.5;

    pauseMusic();
    winSound.addEventListener('ended', resumeMusic, { once: true });
    winSound.play().catch(() => resumeMusic());
}


export function showRoundEnd(game) {
    document.querySelector('.round-end-overlay')?.remove(); // In case the round-end-overlay is still underneath, can happen in forfeits

    if (game.state.status !== 0 || game.state.forfeit_player_id !== null) {
        showGameEnd(game);
        return;
    }

    const status = game.state.round_state.status;
    if (status === lastStatus) return; // To not retrigger the overlay because of short polling
    lastStatus = status;

    let title;
    if (status === 1) {
        title = `${game.state.player_1_name} wins!`;
    }

    else if (status === 2) {
        title = `${game.state.player_2_name} wins!`;
    }

    else if (status === 3) {
        title = 'Draw!';
    }

    else {
        return;
    }

    let leftPlayer;
    let leftSeals;
    let rightSeals;
    let rightPlayer;
    if (game.state.currentUserPlayerId === 0 || game.state.currentUserPlayerId === 1) {
        leftPlayer = 1;
        rightPlayer = 2;
        leftSeals = game.state.player_1_seals;
        rightSeals = game.state.player_2_seals;
    }

    else if (game.state.currentUserPlayerId === 2) {
        leftPlayer = 2;
        rightPlayer = 1;
        leftSeals = game.state.player_2_seals;
        rightSeals = game.state.player_1_seals;
    }

    else {
        return;
    }

    const sealElement = (player, seals) => createElement('div', player === status ? 'text-pop' : '', seals);

    const scoreRow = createElement('div', 'overlay-score',
        createElement('div', 'small-text-background', sealElement(leftPlayer, leftSeals)),
        '–',
        createElement('div', 'small-text-background', sealElement(rightPlayer, rightSeals))
    );

    const overlay = createOverlay(
        document.getElementById('board'),
        'overlay round-end-overlay',
        createHeading(title, game.state.round_state.tiebreakerType),
        scoreRow
    );

    isBoardFrozen = true;
    showContinueButton(game.state.currentUserPlayerId, overlay);

    playWinSound();
}


function showGameEnd(game) {
    // To not stack another overlay because of short polling
    if (document.querySelector('.game-end-overlay')) return;

    let winnerName;
    const status = game.state.status;
    const forfeit_player_id = game.state.forfeit_player_id;

    if (status === 1 || forfeit_player_id === 2) {
        winnerName = game.state.player_1_name;
    }

    else if (status === 2 || forfeit_player_id === 1) {
        winnerName = game.state.player_2_name;
    }

    else {
        return;
    }

    const tiebreakerType = forfeit_player_id === null ? game.state.round_state?.tiebreakerType : null;

    createOverlay(
        document.body,
        'overlay game-end-overlay',
        createHeading(`The Maharaja chooses ${winnerName} as his personal trader!`, tiebreakerType)
    );

    if (lastStatus === 0) { // Don't play the win sound every time the page is visited
        playWinSound();
    }
}
