# Jaipur

Jaipur is a fast-paced 2-player bartering board game. Try to amass more riches than your opponent and be appointed as the Maharaja’s personal trader. To do so, collect and exchange goods at the market, then cash them in for rupees. [Official English rulebook](https://boardgame.bg/jaipur%202nd%20edition).

<img width="1917" height="865" alt="game" src="https://github.com/user-attachments/assets/6b1c3662-c796-4670-bf54-7608514bc95c" />

## Features

- **Variants:** Try alternative versions of the classic game (different market sizes, hand limits, token prices and more)
- **Authentication:** Guest accounts with persistent session cookies
- **Lobbies:** Create, join and overview multiplayer games
- **Spectator Mode:** Watch online games being played
- **Responsive Layout:** Adapts to any screen, game state and user
- **Defensive Design:** Extra focus on security and stability
- **UI Styling:** Thematic images, sounds and fonts
- **Real-time gameplay** using short polling

## API Endpoints

A RESTful API for creating, joining and playing Jaipur games.

| Method | Endpoint | Description |
|------- |---------------------------------- | -------------------------------------------------------------------------------------- |
| `POST` | `/api/games` | Create a new game with the given settings and join it as Player 1 |
| `POST` | `/api/games/{gameCode}/join` | Join an existing game as Player 2 using its code and initialize every needed property |
| `GET` | `/api/games/{gameCode}` | Retrieve a game’s state |
| `POST` | `/api/games/{gameCode}/take` | Execute Jaipur’s take action on the current board state |
| `POST` | `/api/games/{gameCode}/sell` | Execute Jaipur’s sell action on the current board state |
| `POST` | `/api/games/{gameCode}/new-round` | After the ongoing round ends, if possible, Player 1 starts a new round |
| `POST` | `/api/games/{gameCode}/forfeit` | Forfeit and immediately lose the game |
| `GET` | `/api/games/{gameCode}/scores` | Get the head-to-head scores of the users currently playing |
