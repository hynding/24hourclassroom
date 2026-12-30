import { Config } from '@stencil/core';

export const config: Config = {
  namespace: 'app',
  globalStyle: 'src/global/app.css',
  env: {
    apiBaseUrl: process.env.API_BASE_URL ?? 'http://localhost:8000',
    // `token` when the API is the one rebuilt on camis (apps/camis-api); see services/api-options.ts.
    apiAuth: process.env.API_AUTH ?? 'session',
  },
  devServer: {
    // 0.0.0.0 so the dev server is reachable from outside its Docker container
    address: '0.0.0.0',
    port: 3333,
  },
  outputTargets: [
    {
      type: 'www',
      serviceWorker: null,
      copy: [
        { src: 'assets/.htaccess', dest: '.htaccess' },
        // AdSense's authorized-sellers file must sit at the host's root. Built
        // into www/ because the deploy rsyncs www/ with --delete: a file
        // uploaded by hand would be removed on the next deploy.
        { src: 'assets/ads.txt', dest: 'ads.txt' },
        // Browsers and bots ask for /favicon.ico without being told to.
        { src: 'assets/icons/favicon.ico', dest: 'favicon.ico' },
        // The SPA entry on the web host: index.html plus the page's own head.
        { src: 'server/index.php', dest: 'index.php' },
        { src: 'server/page-head.lib.php', dest: 'page-head.lib.php' },
        // MathLive's fonts for the math keyboard (services/math-keyboard.ts).
        // npm workspaces hoist it to the repository's node_modules.
        { src: '../../../node_modules/mathlive/fonts', dest: 'assets/mathlive/fonts' },
      ],
    },
  ],
  testing: {
    // @24hc/api-client and @24hc/shared publish ESM ("type": "module") dist
    // output. Jest's default transform only matches ts/tsx/jsx/css/mjs and
    // ignores all of node_modules, so their compiled `export class ...`
    // syntax fails to parse under jest's CommonJS runtime. Route .js through
    // Stencil's own preprocessor too, and stop ignoring our workspace scope,
    // so those two packages get transpiled like first-party source.
    transform: {
      '^.+\\.(ts|tsx|jsx|css|mjs|js)$': require.resolve('@stencil/core/testing/jest-preprocessor.js'),
    },
    transformIgnorePatterns: ['/node_modules/(?!@24hc)'],
  },
};
