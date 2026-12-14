const CARD_NAMES = ["leather", "spice", "cloth", "silver", "gold", "diamond", "camel"];

export async function fetchGame(gameId) {
    try {
        const response = await fetch(`/jaipur/games/${gameId}`);

        if (!response.ok) {
            console.error(`HTTP error: ${response.status}`);
            return null;
        }

        return await response.json();
    }

    catch (error) {
        console.error(error);
        return null;
    }
}

export async function renderCards(containerId, cardIndices) {
    const container = document.getElementById(containerId);
    const cardElements = [];
    for (const index of cardIndices) {
        const cardName = CARD_NAMES[index];
        const cardImage = document.createElement("img");
        cardImage.src = `images/cards/${cardName}.png`;
        cardImage.alt = cardName;
        cardImage.style.width = "7.5%";
        cardImage.style.marginRight = "10px";
        cardElements.push(cardImage);
    }

    container.replaceChildren(...cardElements);
}
