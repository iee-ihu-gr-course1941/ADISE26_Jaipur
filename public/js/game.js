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

export function renderCards(containerId, cardIndices) {
    const container = document.getElementById(containerId);
    const cardElements = [];
    for (const index of cardIndices) {
        const cardName = COMPONENT_NAMES[index];
        const cardImage = document.createElement("img");
        cardImage.src = `images/cards/${cardName}.png`;
        cardImage.alt = cardName;
        cardElements.push(cardImage);
    }

    container.replaceChildren(...cardElements);
}
