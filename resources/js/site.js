import './site/main.js';
import './site/pages.js';

// Puts every site image in the Vite manifest so Blade can use Vite::asset().
// Eager ?url stops the glob being tree-shaken; only the URL strings land in the bundle.
import.meta.glob('../images/site/**', { eager: true, query: '?url', import: 'default' });
