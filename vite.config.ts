import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import { svelte } from '@sveltejs/vite-plugin-svelte';
import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig, lazyPlugins } from 'vite-plus';

const isSvelteCheck = process.argv.some((argument) =>
    argument.includes('svelte-check'),
);

// laravel-vite-plugin stops a dev server in CI. svelte-check and Vitest load
// this config the same way as a dev server, but they start no server.
if (isSvelteCheck || process.env.VITEST) {
    process.env.LARAVEL_BYPASS_ENV_CHECK ??= '1';
}

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
        }),
        inertia(),
        tailwindcss(),
        svelte(),
        wayfinder({
            formVariants: true,
        }),
    ]),
    // Svelte docs: tests must load the browser build of Svelte, not the
    // server build. Only Vitest sets VITEST, so the app build does not change.
    resolve: process.env.VITEST ? { conditions: ['browser'] } : undefined,
    // Frontend tests (`pnpm run test`). jsdom gives each test a page to render
    // components into. docs/testing.md explains the setup.
    test: {
        environment: 'jsdom',
        include: ['resources/js/**/*.test.ts'],
        setupFiles: ['resources/js/tests/setup.ts'],
    },
    server: {
        // Herd names the dev host after the folder ("Itera.test"). The browser
        // sends "itera.test", and the hot-reload websocket compares hosts by case.
        allowedHosts: ['.test'],
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    // Pre-commit tasks for staged files. The .vite-hooks/pre-commit hook runs them.
    staged: {
        '*.{js,mjs,cjs,ts,svelte,css,json,md,yml,yaml}': 'vp check --fix',
        '*.php': 'php vendor/bin/pint',
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            // The Wasmer CLI rewrites app.yaml with its own format on each deploy.
            'app.yaml',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
            // Vendored from shadcn-svelte. Keep it as published.
            'resources/css/typeset.css',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
