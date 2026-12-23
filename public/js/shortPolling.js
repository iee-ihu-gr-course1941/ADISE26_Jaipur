import { request } from './request.js';
import { render } from './game/renderGame.js';

export async function shortPolling(gameCode) {
    let previousGameText = '';

    while (true) {
        try {
            const response = await request(`/jaipur/api/games/${gameCode}`, {
                method: 'GET',
                headers: { 'Accept': 'application/json' }
            });

            if (response !== null) {
                const gameText = await response.text();

                if (previousGameText !== gameText) {
                    render(JSON.parse(gameText));
                    previousGameText = gameText;
                }
            }
        }

        // Successful response but an error occurred
        catch (error) {
            console.error(error);
        }

        await new Promise(resolve => setTimeout(resolve, 500));
    }
}
