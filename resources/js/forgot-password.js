document.addEventListener('DOMContentLoaded', () => {
    const starField = document.getElementById('starField');
    if (starField && starField.children.length === 0) {
        const totalStars = 75;
        const sizes = [1, 1.5, 2, 2.5];
        const colors = ['#F8F6EE', '#C7D2E0', '#F0D79A'];

        for (let i = 0; i < totalStars; i++) {
            const star = document.createElement('span');
            const size = sizes[Math.floor(Math.random() * sizes.length)];
            const color = colors[Math.floor(Math.random() * colors.length)];

            star.className = 'sky-star';
            star.style.width = `${size}px`;
            star.style.height = `${size}px`;
            star.style.left = `${(1 + Math.random() * 98).toFixed(2)}%`;
            star.style.top = `${(2 + Math.random() * 96).toFixed(2)}%`;
            star.style.backgroundColor = color;
            star.style.boxShadow = size >= 2 ? `0 0 ${size * 2.5}px rgba(248, 246, 238, 0.45)` : 'none';
            star.style.animationDuration = `${(2.4 + Math.random() * 4.2).toFixed(2)}s`;
            star.style.animationDelay = `${(-Math.random() * 5).toFixed(2)}s`;

            starField.appendChild(star);
        }
    }
});
