import { handleButtonRequest } from '../ui/button-request.js';

// Switch between the create and join views
function switchView(viewId) {
    document.querySelectorAll('nav button').forEach((button) => {
        button.classList.toggle('active', button.dataset.show === viewId);
    });

   document.querySelectorAll('.view').forEach((view) => {
        view.hidden = view.id !== viewId;
    });
}

document.querySelectorAll('[data-show]').forEach((button) => button.onclick = () => switchView(button.dataset.show));


// When the form button is clicked, get the form data and make a create/join HTTP request with it, then move to the game's
// room
document.querySelector('#create').addEventListener('submit', async (event) => {
    event.preventDefault();
    const { player1Name, ...config } = Object.fromEntries(new FormData(event.target));
    for (const key in config) {
        config[key] = JSON.parse(config[key]);
    }

    const createButton = document.querySelector('#create button');
    const game = await handleButtonRequest(createButton, '/jaipur/api/games', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ player_1_name: player1Name, config: config })
    });

    if (game) {
        window.location.assign(`games/${game.code}`);
    }
});

const JOIN_ERRORS = {
    403: 'You cannot join your own game!',
    404: 'Game code not found!',
    409: 'Game is already full!'
};

const joinForm = document.querySelector('#join');
const joinError = document.querySelector('#join-error');
joinForm.addEventListener('input', () => joinError.textContent = ''); // Clear the error message when the user edits a field

joinForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    joinError.textContent = '';
    const { player2Name, gameCode } = Object.fromEntries(new FormData(joinForm));

    const joinButton = joinForm.querySelector('button');
    let errorText = "Couldn't join, please try again!";

    const game = await handleButtonRequest(joinButton, `/jaipur/api/games/${gameCode}/join`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ player_2_name: player2Name })
    }, (errorResponse) => {
        errorText = JOIN_ERRORS[errorResponse.status] ?? errorText;
    });

    if (game) {
        window.location.assign(`games/${gameCode}`);
    }

    else {
        joinError.textContent = errorText;
    }
});
