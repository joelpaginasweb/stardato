// @ts-check
const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: '.',
  timeout: 30_000,
  use: {
    baseURL: 'http://127.0.0.1:8765',
  },
  webServer: {
    // PHP built-in server with a tests-only router (static files served
    // as-is, clean URLs handled by public/index.php). Dev/test only.
    command: 'php -S 127.0.0.1:8765 -t public tests/e2e/router.php',
    cwd: '../..',
    url: 'http://127.0.0.1:8765/',
    reuseExistingServer: false,
    timeout: 30_000,
  },
});
