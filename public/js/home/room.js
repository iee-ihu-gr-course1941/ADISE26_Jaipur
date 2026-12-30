import { request } from '../network/request.js';

// Show the waiting or match-overview view when its content is ready. Have to do this because these views require fetch calls to
// render
function showView() {
    document.body.offsetHeight;
    document.fonts.ready.then(() => document.documentElement.classList.add('loaded'));
}

setTimeout(showView, 5000);


const gameCode = location.pathname.split('/').pop();
const gameCodeElement = document.querySelector('#game-code');
gameCodeElement.textContent = gameCode;
gameCodeElement.onclick = async () => {
    await navigator.clipboard.writeText(gameCode);
    gameCodeElement.classList.add('copied');
    setTimeout(() => gameCodeElement.classList.remove('copied'), 1500);
};

document.querySelector('#play').onclick = () => window.location.assign(`games/${gameCode}/play`);


// Used to go from 'gameScale: 0' to 'Game Scale: Standard'. Mirrors the create form in lobby.html */
const CONFIG_LABELS = {
    gameScale: ['Game Scale:', { 1: 'Reduced', 0: 'Standard', 2: 'Extended' }, 'Adjusts deck and token count'],
    marketSize: ['Market Size:', { 3: 'Tiny', 4: 'Reduced', 5: 'Standard', 6: 'Extended', 7: 'Vast' }, '3 / 4 / 5 / 6 / 7 market cards'],
    handLimit: ['Hand Limit:', { 5: 'Reduced', 7: 'Standard', 9: 'Extended' }, 'Maximum of 5 / 7 / 9 cards allowed in your hand'],
    tokenPricing: ['Token Pricing:', { 1: 'Reverse', 0: 'Standard', 2: 'Fixed' }, 'How goods token values change as they are claimed'],
    wildDeck: ['Wild Deck:', { false: 'Off', true: 'On' }, 'Random count of each card type'],
    bestOf: ['Best Of:', { 1: '1', 3: '3', 5: '5' }, 'Match length: First to take the majority of the rounds wins']
};

// Show the waiting view and check every x seconds until player 2 has joined to show the match-overview view */
async function renderRoom() {
    const gameResponse = await request(`/jaipur/api/games/${gameCode}`, {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
    });

    const game = await gameResponse.json();

    if (!game.state.player_2_name) {
        // If a user is on the waiting view, and they are not player 1, redirect them to the main menu
        if (game.state.currentUserPlayerId !== 1) {
            window.location.replace('/jaipur/');
            return;
        }

        document.title = 'Awaiting Opponent | Jaipur';
        document.querySelector('#waiting').hidden = false;
        showView();
        setTimeout(renderRoom, 2000);
        return;
    }

    const scoresResponse = await request(`/jaipur/api/games/${gameCode}/scores`, {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
    });

    const scores = await scoresResponse.json();
    const [leftPlayerId, rightPlayerId] = game.state.currentUserPlayerId === 2 ? [2, 1] : [1, 2];

    document.querySelector('#player-1-name').textContent = game.state[`player_${leftPlayerId}_name`];
    document.querySelector('#player-2-name').textContent = game.state[`player_${rightPlayerId}_name`];
    document.querySelector('#player-1-score').textContent = scores.score[leftPlayerId];
    document.querySelector('#player-2-score').textContent = scores.score[rightPlayerId];

    if (game.state.currentUserPlayerId === 0) {
        document.querySelector('#play').textContent = 'Spectate';
    }

    const configElement = document.querySelector('#config');
    for (const [key, value] of Object.entries(game.state.config)) {
        const [keyString, options, tip] = CONFIG_LABELS[key];
        const configRow = document.createElement('div');
        const configRowDt = document.createElement('dt');
        const configRowDd = document.createElement('dd');
        configRowDt.textContent = keyString;
        configRowDt.dataset.tip = tip;
        configRowDd.textContent = options[value];
        configRow.append(configRowDt, configRowDd);
        configElement.append(configRow);
    }

    document.title = 'Match Overview | Jaipur';
    document.querySelector('#waiting').hidden = true;
    document.querySelector('#match-overview').hidden = false;
    showView();
}

void renderRoom();
