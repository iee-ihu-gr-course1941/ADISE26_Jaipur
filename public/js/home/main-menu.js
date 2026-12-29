const playButton = document.querySelector('.button[data-type="start"]');
const rulebookButton = document.querySelector('.button[data-type="rulebook"]');

playButton.addEventListener('click', () => {
    window.location.assign('lobby');
});

rulebookButton.addEventListener('click', () => {
    window.location.assign('https://boardgame.bg/jaipur%202nd%20edition.pdf');
});
