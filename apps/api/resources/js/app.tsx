import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import axios from 'axios';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { initializeTheme } from './hooks/use-appearance';

// The site name from the initial page props; VITE_APP_NAME is the pre-props fallback.
const initialPage = JSON.parse(document.getElementById('app')?.dataset.page ?? '{}') as { props?: { name?: string } };
const appName = initialPage.props?.name || import.meta.env.VITE_APP_NAME || 'Laravel';

// The panel's session is apart from the SPA's on this host, and so is its
// XSRF cookie (App\Http\Middleware\SeparateAdminSession::XSRF_COOKIE).
axios.defaults.xsrfCookieName = 'XSRF-TOKEN-ADMIN';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(<App {...props} />);
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
