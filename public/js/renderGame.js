const COMPONENT_NAMES = ["leather", "spice", "cloth", "silver", "gold", "diamond", "camel", "bonus-3", "bonus-4", "bonus-5"];
const SPECIAL_COMPONENTS = ["camel", "bonus-3", "bonus-4", "bonus-5"];


export function renderBank(tokenValues, maxRowTokens) {
    const bank = document.getElementById("bank");
    bank.style.setProperty("--max-row-tokens", String(maxRowTokens));

    for (const [tokenType, tokenTypeValues] of tokenValues.entries()) {
        const tokenName = COMPONENT_NAMES[tokenType];

        if (!SPECIAL_COMPONENTS.includes(tokenName)) {
            const tokenTypeElements = [];
            const tokenRow = bank.querySelector(`.token-row[data-good="${tokenName}"]`);

            for (const tokenValue of tokenTypeValues) {
                const tokenImage = document.createElement("img");
                tokenImage.src = `images/tokens/${tokenName}-${tokenValue}.png`;
                tokenImage.alt = `${tokenName}-${tokenValue}`;
                tokenTypeElements.push(tokenImage);
            }

            tokenRow.replaceChildren(...tokenTypeElements);
        }

        // Handle the special token row, only the count of bonus tokens is known, not their values
        else {
            const tokenCount = (tokenName === "camel") ? tokenTypeValues.length : tokenTypeValues;
            const specialTokenTypeElements = [];
            const tokenPile = bank.querySelector(`.special-row .token-pile[data-token="${tokenName}"]`);

            for (let i = 0; i < tokenCount; i += 1) {
                const tokenImage = document.createElement("img");
                tokenImage.src = `images/tokens/${tokenName}.png`;
                tokenImage.alt = tokenName;
                specialTokenTypeElements.push(tokenImage);
            }

            tokenPile.replaceChildren(...specialTokenTypeElements);
        }
    }
}


export function renderPlayerArea(playerAreaData, playerId, maxPlayerAreaCards) {
    const field = document.getElementById("field");
    field.style.setProperty("--max-player-area-cards", String(maxPlayerAreaCards));
    const playerArea = document.querySelector(`.player-area[data-player="${playerId}"]`);

    const hand = playerArea.querySelector(".hand");
    const herd = playerArea.querySelector(".herd");
    const cardElements = [];
    const camelElements = [];

    if (playerAreaData["hand"]) {
        const cardIndices = playerAreaData["hand"];
        const herdSize = playerAreaData["herd"];

        for (const cardIndex of cardIndices) {
            const cardName = COMPONENT_NAMES[cardIndex];
            const cardImage = document.createElement("img");
            cardImage.src = `images/cards/${cardName}.png`;
            cardImage.alt = cardName;
            cardElements.push(cardImage);
        }

        for (let i = 0; i < herdSize; i += 1) {
            const camelImage = document.createElement("img");
            camelImage.src = `images/cards/camel.png`;
            camelImage.alt = "camel";
            camelElements.push(camelImage);
        }
    }

    else {
        for (let i = 0; i < playerAreaData["handSize"]; i += 1) {
            const cardImage = document.createElement("img");
            cardImage.src = "images/cards/back.png";
            cardImage.alt = "back";
            cardElements.push(cardImage);
        }

        if (playerAreaData["herdNonZero"]) {
            const cardImage = document.createElement("img");
            cardImage.src = "images/cards/camel.png";
            cardImage.alt = "camel";
            camelElements.push(cardImage);
        }
    }

    hand.replaceChildren(...cardElements);
    herd.replaceChildren(...camelElements);
}


export function renderMarket(cardIndices) {
    const market = document.getElementById("market");
    const cardElements = [];

    for (const cardIndex of cardIndices) {
        const cardName = COMPONENT_NAMES[cardIndex];
        const cardImage = document.createElement("img");
        cardImage.src = `images/cards/${cardName}.png`;
        cardImage.alt = cardName;
        cardElements.push(cardImage);
    }

    market.replaceChildren(...cardElements);
}


export function renderDeck(deckSize) {
    const deck = document.getElementById("deck");
    const cardElements = [];

    for (let i = 0; i < deckSize; i += 1) {
        const backImage = document.createElement("img");
        backImage.src = `images/cards/back.png`;
        backImage.alt = "back";
        cardElements.push(backImage);
    }

    deck.replaceChildren(...cardElements);
}
