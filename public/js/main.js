import { fetchGame } from "./api.js";
import { renderBank } from "./game.js";

const game = await fetchGame("IDWT");

if (game) {
    renderBank(game.state.round_state.bank, game.state.max_row_tokens);
}
