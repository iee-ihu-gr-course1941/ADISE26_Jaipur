export function shake(element, duration) {
    element.animate(
        {
            transform: [0, -1, 2, -4, 4, -4, 4, -4, 2, -1, 0]
                .map(x => `translateX(${x}px)`)
        },

        { duration: duration, easing: 'cubic-bezier(.36, .07, .19, .97)' }
    );
}
