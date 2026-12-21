import { fetchGame } from "./api.js";
import { renderBank, renderPlayerArea, renderMarket, renderDeck, renderActionBar, applyPerspective, applyTurn } from "./renderGame.js";

const game = await fetchGame("UST6");

console.log(game);

if (game) {
    renderBank(game.state.round_state.bank);
    renderPlayerArea("1", game.state.currentUserPlayerId, game.state.round_state.playerAreas["1"],game.state.max_player_area_cards);
    renderPlayerArea("2", game.state.currentUserPlayerId, game.state.round_state.playerAreas["2"], game.state.max_player_area_cards);
    renderMarket(game.state.round_state.market);
    renderDeck(game.state.round_state.deckSize);
    renderActionBar("1", game.state.currentUserPlayerId, game.state.player_1_name, game.state.round_state.playerAreas["1"].tokens, game.state.player_1_seals, game.state.round_number, game.state.round_state.deckSize);
    renderActionBar("2", game.state.currentUserPlayerId, game.state.player_2_name, game.state.round_state.playerAreas["2"].tokens, game.state.player_2_seals, game.state.round_number, game.state.round_state.deckSize);
    applyPerspective(game.state.currentUserPlayerId);
    applyTurn(game.state.round_state.turnPlayerId);
}
