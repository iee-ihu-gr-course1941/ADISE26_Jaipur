const startScreen = document.getElementById('start-screen');

startScreen.addEventListener('click', async () => {
    try {
        await document.documentElement.requestFullscreen();
    }

    catch (error) {
        console.error(error);
        startScreen.hidden = true; // Fullscreen unavailable, hide the screen anyway
        return;
    }

    screen.orientation?.lock?.('landscape').catch(console.error);
});

// Start screen is hidden in fullscreen and visible on exit
document.addEventListener('fullscreenchange', () => {
    startScreen.hidden = Boolean(document.fullscreenElement);
});
