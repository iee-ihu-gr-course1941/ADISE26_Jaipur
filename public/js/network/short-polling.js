import { request } from './request.js';
import { render } from '../game/render-game.js';
import { showRoundEnd, isBoardFrozen } from '../game/round-game-end.js';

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
                    const game = JSON.parse(gameText);

                    // Don't render anything if the board is frozen except if a player forfeited
                    if (!isBoardFrozen || game.state.forfeit_player_id !== null) {
                        render(game);
                        showRoundEnd(game);
                        previousGameText = gameText;
                    }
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
