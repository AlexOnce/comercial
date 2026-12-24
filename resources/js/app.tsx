import './bootstrap';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

const pages = import.meta.glob('./pages/**/*.tsx');

createInertiaApp({
    title: (title) => (title ? `${title} · TAMep Comercial` : 'TAMep Comercial'),
    resolve: async (name) => {
        const path = `./pages/${name}.tsx`;
        const loader = pages[path];
        if (!loader) {
            throw new Error(`Inertia page not found: ${path}`);
        }
        const mod = (await loader()) as { default: React.ComponentType };
        return mod.default;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#0284c7',
        showSpinner: false,
    },
});
