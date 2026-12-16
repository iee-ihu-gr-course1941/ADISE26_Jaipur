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
