const SONGS = [
    'songs/bg-1.mp3',
    'songs/bg-2.mp3',
    'songs/bg-3.mp3',
    'songs/bg-4.mp3',
    'songs/bg-5.mp3',
    'songs/bg-6.mp3',
    'songs/bg-7.mp3',
    'songs/bg-8.mp3'
];

const PLAYS_PER_SONG = 2;
let isSfxPlaying = false;
let playCount;
let song;

const music = new Audio();
music.volume = 0.05;
music.muted = localStorage.getItem('muted') === 'true';
const savedMusic = JSON.parse(sessionStorage.getItem('music'));


export function pauseMusic() {
    isSfxPlaying = true;
    music.pause();
}

export function resumeMusic() {
    isSfxPlaying = false;
    if (!document.hidden) { // Only if the tab is open
        start();
    }
}

function start() {
    if (isSfxPlaying) {
        return;
    }

    music.play().catch(() => {});
}

function playSong(path, currentTime = 0, newPlayCount = 1) {
    song = path;
    playCount = newPlayCount;
    music.src = path;
    music.currentTime = currentTime;
    start();
}

function playRandomSong() {
    playSong(SONGS[Math.floor(Math.random() * SONGS.length)]);
}

function handleSongEnd() {
    if (playCount < PLAYS_PER_SONG) {
        playCount += 1;
        start();
    }

    else {
        playRandomSong();
    }
}

// Because autoplay is usually blocked, also start on the first click or key press
function startIfPaused() {
    if (music.paused) {
        start();
    }
}


// Each new page forces a full reload, so remember the song, position and play count
window.addEventListener('pagehide', () => {
    sessionStorage.setItem('music', JSON.stringify({ song: song, currentTime: music.currentTime, playCount: playCount }));
});

music.addEventListener('ended', handleSongEnd);

document.addEventListener('click', startIfPaused);
document.addEventListener('keydown', startIfPaused);

// Pause/start the music when the tab closes/opens
document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        music.pause();
    }

    else {
        start();
    }
});


if (savedMusic) {
    playSong(savedMusic.song, savedMusic.currentTime, savedMusic.playCount);
}

else {
    playRandomSong();
}


const muteButton = document.createElement('button');
muteButton.type = 'button';
muteButton.className = 'button';
muteButton.dataset.type = 'mute';

function renderMuteButton() {
    const slash = music.muted ? '<path d="M3 3l18 18"/>' : '';

    muteButton.innerHTML = `
        <svg viewBox="0 0 24 24" width="1.5em" height="1.5em" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="9" cy="17" r="3" fill="currentColor"/>
            <path d="M12 17V3c1 4 7 4 6 10"/>
            ${slash}
        </svg>
  `;
}

muteButton.addEventListener('click', () => {
    music.muted = !music.muted;
    localStorage.setItem('muted', String(music.muted));
    renderMuteButton();
});

renderMuteButton();

// If on the game screen, add the mute button in the game controls, otherwise use the floating-mute-button CSS class and
// add it to the document
const gameControls = document.querySelector('.game-controls');
if (gameControls) {
    gameControls.append(muteButton);
}

else {
    muteButton.classList.add('floating-mute-button');
    document.body.append(muteButton);
}
