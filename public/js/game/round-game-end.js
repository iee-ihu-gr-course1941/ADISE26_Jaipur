import { createElement } from '../lib/create-element.js'
import { request } from '../network/request.js';

let lastStatus = null;

export function showRoundEnd(game) {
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

    const overlay = createOverlay('overlay',
        createElement('div', 'overlay-title', title),
        scoreRow
    );

    overlay.addEventListener('animationend', (event) => {
        if (event.target !== overlay) return;
        overlay.remove();

        const gameCode = window.location.pathname.match(new RegExp('^/jaipur/games/([A-Za-z0-9]+)/play$'))[1];

        // The host starts the new round
        if (game.state.currentUserPlayerId === 1) {
            void request(`/jaipur/api/games/${gameCode}/new-round`, {
                method: 'POST',
                headers: { 'Accept': 'application/json' }
            });
        }
    });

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

    createOverlay('overlay game-end-overlay',
        createElement('div', 'overlay-title', `The Maharaja chooses ${winnerName} as his personal trader!`)
    );

    if (lastStatus === 0) { // Don't play the win sound every time the page is visited
        playWinSound();
    }
}


function createOverlay(className, ...children) {
    const overlay = createElement('div', className, ...children);
    document.body.append(overlay);
    return overlay;
}


function playWinSound() {
    const winSound = new Audio('sounds/win.mp3');
    winSound.volume = 0.5;
    winSound.play().catch(() => {});
}
