import { fetchGame, renderCards } from './api.js';

const game = await fetchGame("9PQX");

if (game) {
    await renderCards("market-container", game.state.round_state.market);
}
