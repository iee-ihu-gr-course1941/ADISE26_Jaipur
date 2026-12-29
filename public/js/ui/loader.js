// Wait until the window and fonts are ready to show the page, works with base.css
const show = () => document.documentElement.classList.add('loaded');
const windowLoaded = document.readyState === 'complete' ? Promise.resolve() : new Promise(r => window.addEventListener('load', r));
Promise.all([windowLoaded, document.fonts.ready]).then(show);
setTimeout(show, 5000);
