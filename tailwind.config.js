/** Static build only: the generated CSS is committed to public/assets/css. */
module.exports = {
    darkMode: 'class',
    content: [
        './views/**/*.php',
        './controllers/**/*.php',
        './public/assets/js/**/*.js',
    ],
    // Classes composed at runtime (e.g. "alert-<?= $type ?>").
    safelist: [
        'alert-success', 'alert-error', 'alert-warning',
        'badge-brand', 'badge-success', 'badge-warning', 'badge-danger', 'badge-neutral',
        'bio-bg-plain', 'bio-bg-gradient', 'bio-bg-dots', 'bio-shape-rounded', 'bio-shape-pill', 'bio-shape-square',
        'mock-bg-plain', 'mock-bg-gradient', 'mock-bg-dots',
    ],
    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#f5f3ff',
                    100: '#ede9fe',
                    200: '#ddd6fe',
                    300: '#c4b5fd',
                    400: '#a78bfa',
                    500: '#8b5cf6',
                    600: '#7c3aed',
                    700: '#6d28d9',
                    800: '#5b21b6',
                    900: '#4c1d95',
                    950: '#2e1065',
                },
            },
        },
    },
    plugins: [],
};
