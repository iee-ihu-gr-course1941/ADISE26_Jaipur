const COMPONENT_NAMES = ['leather', 'spice', 'cloth', 'silver', 'gold', 'diamond', 'camel', 'bonus-3', 'bonus-4', 'bonus-5'];
const SPECIAL_COMPONENTS = ['camel', 'bonus-3', 'bonus-4', 'bonus-5'];
const BONUS_TOKENS = ['bonus-3', 'bonus-4', 'bonus-5'];


export function renderBank(tokenValues) {
    const bank = document.getElementById('bank');

    for (const [tokenType, tokenTypeValues] of tokenValues.entries()) {
        const tokenName = COMPONENT_NAMES[tokenType];

        if (!SPECIAL_COMPONENTS.includes(tokenName)) {
            const tokenTypeElements = [];
            const tokenRow = bank.querySelector(`.token-row[data-type="${tokenName}"]`);

            for (const tokenValue of tokenTypeValues) {
                const tokenImage = document.createElement('img');
                tokenImage.src = `images/tokens/${tokenName}-${tokenValue}.png`;
                tokenImage.alt = `${tokenName}-${tokenValue}`;
                tokenTypeElements.push(tokenImage);
            }

            tokenRow.replaceChildren(...tokenTypeElements);
        }

        // Handle the special token row, only the count of bonus tokens is known, not their values
        else {
            const tokenCount = (tokenName === 'camel') ? tokenTypeValues.length : tokenTypeValues;
            const specialTokenTypeElements = [];
            const tokenPile = bank.querySelector(`.special-row .token-pile[data-type="${tokenName}"]`);

            for (let i = 0; i < tokenCount; i += 1) {
                const tokenImage = document.createElement('img');
                tokenImage.src = `images/tokens/${tokenName}.png`;
                tokenImage.alt = tokenName;
                specialTokenTypeElements.push(tokenImage);
            }

            tokenPile.replaceChildren(...specialTokenTypeElements);
        }
    }
}


export function renderPlayerArea(playerId, currentUserPlayerId, playerAreaData, maxPlayerAreaCards) {
    const field = document.getElementById('field');
    field.style.setProperty('--max-player-area-cards', String(maxPlayerAreaCards));
    const playerArea = field.querySelector(`.player-area[data-id="${playerId}"]`);

    const hand = playerArea.querySelector('.hand');
    const herd = playerArea.querySelector('.herd');
    const cardElements = [];
    const camelElements = [];

    if (playerId === String(currentUserPlayerId)) {  // If this player area belongs to the current user
        const cardIds = playerAreaData['hand'];
        const herdSize = playerAreaData['herd'];

        for (const cardId of cardIds) {
            const cardName = COMPONENT_NAMES[cardId];
            const cardImage = document.createElement('img');
            cardImage.src = `images/cards/${cardName}.png`;
            cardImage.alt = cardName;
            cardImage.classList.add('clickable-card');
            cardImage.dataset.cardId = cardId;

            cardImage.addEventListener('click', () => {
                cardImage.classList.toggle('clicked-card');
            });

            cardElements.push(cardImage);
        }

        for (let i = 0; i < herdSize; i += 1) {
            const camelImage = document.createElement('img');
            camelImage.src = `images/cards/camel.png`;
            camelImage.alt = 'camel';
            camelImage.classList.add('clickable-card');
            camelImage.dataset.cardId = "6";

            camelImage.addEventListener('click', () => {
                camelImage.classList.toggle('clicked-card');
            });

            camelElements.push(camelImage);
        }
    }

    else {
        for (let i = 0; i < playerAreaData['handSize']; i += 1) {
            const cardImage = document.createElement('img');
            cardImage.src = 'images/cards/back.png';
            cardImage.alt = 'back';
            cardElements.push(cardImage);
        }

        if (playerAreaData['herdNonZero']) {
            const cardImage = document.createElement('img');
            cardImage.src = 'images/cards/camel.png';
            cardImage.alt = 'camel';
            camelElements.push(cardImage);
        }
    }

    hand.replaceChildren(...cardElements);
    herd.replaceChildren(...camelElements);
}


export function renderMarket(cardIds) {
    const market = document.getElementById('market');
    const cardElements = [];

    for (const [marketIndex, cardId] of cardIds.entries()) {
        const cardName = COMPONENT_NAMES[cardId];
        const cardImage = document.createElement('img');
        cardImage.src = `images/cards/${cardName}.png`;
        cardImage.alt = cardName;
        cardImage.classList.add('clickable-card');
        cardImage.dataset.marketIndex = marketIndex;
        cardImage.dataset.cardId = cardId;

        cardImage.addEventListener('click', () => {
            // If one camel card is selected, select them all
            if (cardName === 'camel') {
                const shouldSelect = !cardImage.classList.contains('clicked-card');
                for (const camel of market.querySelectorAll('[data-card-id="6"]')) {
                    camel.classList.toggle('clicked-card', shouldSelect);
                }
            }

            else {
                cardImage.classList.toggle('clicked-card');
            }
        });

        cardElements.push(cardImage);
    }

    market.replaceChildren(...cardElements);
}


export function renderDeck(deckSize) {
    const deck = document.getElementById('deck');
    const cardElements = [];

    for (let i = 0; i < deckSize; i += 1) {
        const backImage = document.createElement('img');
        backImage.src = `images/cards/back.png`;
        backImage.alt = 'back';
        cardElements.push(backImage);
    }

    deck.replaceChildren(...cardElements);
}


export function renderActionBar(playerId, currentUserPlayerId, playerNameString, playerTokens, playerSeals, roundNumber, deckSize, turnPlayerId) {
    const actionBar = document.getElementById('game-bar');
    const playerInfo = actionBar.querySelector(`.player-data[data-id="${playerId}"]`);
    playerInfo.querySelector('.player-name').textContent = (playerNameString) ? playerNameString : 'Player ' + playerId;

    // All normal tokens contribute to the score. Bonus tokens only contribute to their owner's score, the other users just
    // see the count
    let tempPlayerScore = 0;
    let bonusTokenCounts = [0, 0, 0];
    for (const playerToken of playerTokens) {
        if (!BONUS_TOKENS.includes(COMPONENT_NAMES[playerToken.type])) {
            tempPlayerScore += playerToken.value;
        }

        else {
            if (playerToken.value === null) {
                bonusTokenCounts[BONUS_TOKENS.indexOf(COMPONENT_NAMES[playerToken.type])] += 1;
            }

            else {
                tempPlayerScore += playerToken.value;
            }
        }
    }

    const playerScore = playerInfo.querySelector('.player-score');
    playerScore.querySelector('.rupee-group .rupee-count').textContent = String(tempPlayerScore);

    // Show the player bonus token row to everyone except its owner
    if (playerId !== String(currentUserPlayerId)) {
        playerScore.querySelector(`.player-bonus-tokens .token-group[data-type="3"] .token-image`).hidden = false;
        playerScore.querySelector(`.player-bonus-tokens .token-group[data-type="4"] .token-image`).hidden = false;
        playerScore.querySelector(`.player-bonus-tokens .token-group[data-type="5"] .token-image`).hidden = false;
        playerScore.querySelector(`.player-bonus-tokens .token-group[data-type="3"] .token-count`).textContent = String(bonusTokenCounts[0]);
        playerScore.querySelector(`.player-bonus-tokens .token-group[data-type="4"] .token-count`).textContent = String(bonusTokenCounts[1]);
        playerScore.querySelector(`.player-bonus-tokens .token-group[data-type="5"] .token-count`).textContent = String(bonusTokenCounts[2]);
    }

    playerInfo.querySelector('.seal-group .seal-count').textContent = String(playerSeals);

    actionBar.querySelector('.info-group[data-type="roundNumber"] dd').textContent = roundNumber;
    actionBar.querySelector('.info-group[data-type="deckSize"] dd').textContent = deckSize;

    const buttonGroup = actionBar.querySelector('.button-group');

    if (currentUserPlayerId === 0) {
        buttonGroup.hidden = true;
    }

    const takeButton = buttonGroup.querySelector('.request-button[data-type="take"]');
    const sellButton = buttonGroup.querySelector('.request-button[data-type="sell"]');
    takeButton.disabled = currentUserPlayerId !== turnPlayerId;
    sellButton.disabled = currentUserPlayerId !== turnPlayerId;
}


// Render the current user's player area and info at the bottom of the field and at the left of the action bar respectively.
// If the current user is a spectator, player id = 1 is rendered as first. The underlying HTML stays the same
export function applyPerspective(currentUserPlayerId) {
    const firstPlayerId = (currentUserPlayerId === 2) ? 2 : 1;
    const secondPlayerId = (firstPlayerId === 1) ? 2 : 1;

    const field = document.getElementById('field');
    field.append(
        field.querySelector(`.player-area[data-id="${secondPlayerId}"]`),
        field.querySelector('#market-deck'),
        field.querySelector(`.player-area[data-id="${firstPlayerId}"]`)
    );

    const actionBar = document.getElementById('game-bar');
    actionBar.append(
        actionBar.querySelector(`.player-data[data-id="${firstPlayerId}"]`),
        actionBar.querySelector('.action-info-group'),
        actionBar.querySelector(`.player-data[data-id="${secondPlayerId}"]`),
    );
}


// Change the name color of the player whose turn it is
export function applyTurn(turnPlayerId) {
    for (const playerId of [1, 2]) {
        document.querySelector(`#game-bar .player-data[data-id="${playerId}"] .player-name`).classList.toggle('active-turn', playerId === turnPlayerId);
    }
}


export function render(game) {
    renderBank(game.state.round_state.bank);
    renderPlayerArea('1', game.state.currentUserPlayerId, game.state.round_state.playerAreas['1'],game.state.max_player_area_cards);
    renderPlayerArea('2', game.state.currentUserPlayerId, game.state.round_state.playerAreas['2'], game.state.max_player_area_cards);
    renderMarket(game.state.round_state.market);
    renderDeck(game.state.round_state.deckSize);
    renderActionBar('1', game.state.currentUserPlayerId, game.state.player_1_name, game.state.round_state.playerAreas['1'].tokens, game.state.player_1_seals, game.state.round_number, game.state.round_state.deckSize, game.state.round_state.turnPlayerId);
    renderActionBar('2', game.state.currentUserPlayerId, game.state.player_2_name, game.state.round_state.playerAreas['2'].tokens, game.state.player_2_seals, game.state.round_number, game.state.round_state.deckSize, game.state.round_state.turnPlayerId);
    applyPerspective(game.state.currentUserPlayerId);
    applyTurn(game.state.round_state.turnPlayerId);
}
