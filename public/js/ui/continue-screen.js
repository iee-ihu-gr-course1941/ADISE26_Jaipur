const continueScreen = document.getElementById('continue-screen');

continueScreen.addEventListener('click', async () => {
    try {
        await document.documentElement.requestFullscreen();
    }

    catch (error) {
        console.error(error);
        continueScreen.hidden = true; // Fullscreen unavailable, hide the screen anyway
        return;
    }

    screen.orientation?.lock?.('landscape').catch(console.error);
});

// The continue screen is hidden in fullscreen and visible on exit
document.addEventListener('fullscreenchange', () => {
    continueScreen.hidden = Boolean(document.fullscreenElement);
});
