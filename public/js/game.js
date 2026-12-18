import { fetchGame } from "./api.js";
import { renderBank, renderPlayerArea, renderMarket, renderDeck } from "./renderGame.js";

const game = await fetchGame("IDWT");

if (game) {
    renderBank(game.state.round_state.bank, game.state.max_row_tokens);
    renderPlayerArea(game.state.round_state.playerAreas["1"], "1", game.state.max_player_area_cards);
    renderPlayerArea(game.state.round_state.playerAreas["2"], "2", game.state.max_player_area_cards);
    renderMarket(game.state.round_state.market);
    renderDeck(game.state.round_state.deckSize);
}
