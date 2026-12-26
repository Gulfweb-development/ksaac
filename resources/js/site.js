import './site/main.js';
import './site/pages.js';
import fallbackLogo from '../images/site/logo/ksaac-logo.png';

// Puts every site image in the Vite manifest so Blade can use Vite::asset().
// Eager ?url stops the glob being tree-shaken; only the URL strings land in the bundle.
import.meta.glob('../images/site/**', { eager: true, query: '?url', import: 'default' });

// Missing upload (file deleted or never uploaded): swap the broken <img> for the site logo on a tinted card.
const markBroken = (img) => {
    if (img.classList.contains('img-missing')) return; // the logo itself failed: stop, no loop
    img.classList.add('img-missing');
    img.closest('picture')?.querySelectorAll('source').forEach((s) => s.remove());
    img.removeAttribute('srcset');
    img.src = fallbackLogo;
};
document.addEventListener('error', (e) => e.target instanceof HTMLImageElement && markBroken(e.target), true);
// Images that already failed before this module ran.
[...document.images].filter((img) => img.complete && img.src && !img.naturalWidth && !/.svg$/i.test(img.src)).forEach(markBroken);
