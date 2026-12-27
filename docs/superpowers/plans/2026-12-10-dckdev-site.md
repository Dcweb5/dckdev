# DCKDEV Site Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver a responsive DCKDEV agency site with an accessible canvas character, a secure DeepSeek chatbot backed by SQLite, and a protected conversation admin area for cPanel.

**Architecture:** Keep the front end framework-free (`index.html`, `styles.css`, `app.js`). Serve a small PHP JSON API that owns DeepSeek credentials and SQLite persistence. Put admin authentication and conversation management in separate PHP routes and keep secrets/database outside the public webroot where possible.

**Tech Stack:** HTML5, CSS, vanilla JavaScript, GSAP/ScrollTrigger, Canvas 2D, PHP 8.1+, cURL, PDO SQLite, Node.js built-in test runner, PHP CLI smoke tests, Playwright CLI.

---

## File map

- Create `index.html`: deployable page with the six approved sections and accessible chatbot markup.
- Create `styles.css`: design tokens, light/dark themes, components, responsive layouts, reduced-motion behavior.
- Create `app.js`: theme persistence, section navigation, GSAP/ScrollTrigger, canvas portrait, constellation, contact links, chatbot client.
- Use the existing root-level `personnage.png` directly as the transparent canvas source; keep the original Gemini HTML and MP4s untouched as source/reference files.
- Create `api/bootstrap.php`: private configuration loading, PDO connection, schema setup and common JSON responses.
- Create `api/chat-service.php`: validate chat requests, persist turns and call DeepSeek through an injectable transport for tests.
- Create `api/chat.php`: thin HTTP entry point that validates method/content type and returns safe JSON.
- Create `api/rate-limit.php`: pure session-request throttle helper for automated testing.
- Create `api/purge-expired.php`: CLI-only daily retention task for cPanel cron.
- Create `api/chat-store.php`: focused SQLite conversation/message functions and retention purge.
- Create `admin/auth.php`, `admin/index.php`, `admin/login.php`, `admin/logout.php`, `admin/export.php`, `admin/delete.php`: session auth and protected conversation tools.
- Create `private/config.example.php` and `README-DEPLOYMENT.md`: secret-free configuration template and cPanel setup.
- Create `tests/site.test.mjs`, `tests/chat-store-test.php`, `tests/chat-api-test.php`, `tests/admin-test.php`, `tests/rate-limit-test.php`: structural frontend, persistence, API, admin and session-throttle checks.

No Git commits are planned: the workspace is not currently a Git repository.

## Task 1: Establish frontend acceptance tests

**Files:**
- Create: `tests/site.test.mjs`
- Test: `tests/site.test.mjs`

- [ ] **Step 1: Write the failing structural tests**

```js
import test from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";

const htmlPath = fileURLToPath(new URL("../index.html", import.meta.url));
const html = readFileSync(htmlPath, "utf8");
const ids = ["sec-hero", "sec-web", "sec-orbit", "sec-ia", "sec-gestion", "sec-offres"];

test("has the six DCKDEV sections in the approved order", () => {
  const positions = ids.map((id) => html.indexOf(`id="${id}"`));
  assert.ok(positions.every((position) => position >= 0));
  assert.deepEqual(positions, [...positions].sort((a, b) => a - b));
});

test("uses the transparent portrait canvas and no video elements", () => {
  assert.match(html, /<canvas[^>]+id="character-canvas"/);
  assert.doesNotMatch(html, /<video\b/i);
  assert.match(html, /assets\/personnage\.png/);
});

test("loads separated styles and application code", () => {
  assert.match(html, /href="styles\.css"/);
  assert.match(html, /src="app\.js"/);
});

test("includes keyboard-accessible chat and contact controls", () => {
  assert.match(html, /id="chatbot-toggle"/);
  assert.match(html, /aria-label=/);
  assert.match(html, /data-contact="whatsapp"/);
  assert.match(html, /data-contact="email"/);
  assert.match(html, /data-contact="telegram"/);
});
```

- [ ] **Step 2: Run the tests to confirm the missing page fails**

Run: `node --test tests/site.test.mjs`  
Expected: FAIL with `ENOENT` because `index.html` does not exist yet.

## Task 2: Build the responsive editorial storefront

**Files:**
- Create: `index.html`
- Create: `styles.css`
- Test: `tests/site.test.mjs`

- [ ] **Step 1: Add the accessible HTML skeleton and approved sections**

Create semantic header, main, six section IDs from Task 1, offer cards, footer contact links, and chatbot dialog. The character canvas is `aria-hidden="true"` and `pointer-events:none`; provide a separate transparent button over the portrait with `aria-label="Passer à la section suivante"`. Include `#chatbot-toggle`, a dialog with `aria-expanded`, a live message region, a message form, and a privacy notice visible before the first request.

The hero uses DCKDEV branding and the supplied French services. The offers contain deliverables and audit calls to action without invented pricing or performance claims.

- [ ] **Step 2: Run the structural tests and verify they pass**

Run: `node --test tests/site.test.mjs`  
Expected: four passing tests; no `<video>` tag in `index.html`.

- [ ] **Step 3: Add theme, layout, card, constellation and widget styles**

Use CSS custom properties for cream `#f4f3ef`, near-black `#09090b`, cobalt, text and borders. Add breakpoints for small/mobile/tablet/desktop; make the constellation wrap into a readable grid on narrow screens. Under `prefers-reduced-motion: reduce`, disable smooth-scroll and nonessential transitions.

- [ ] **Step 4: Re-run tests and inspect responsive pages**

Run: `node --test tests/site.test.mjs`  
Expected: all four tests pass. Start a temporary static server with `python -m http.server 8000` from the project root, then use `playwright-cli open http://127.0.0.1:8000/` at desktop and mobile viewports. Check horizontal overflow, menu links, character placement and chatbot overlap.

## Task 3: Add canvas portrait and scroll interactions

**Files:**
- Create: `app.js`
- Modify: `index.html`
- Modify: `styles.css`
- Test: `tests/site.test.mjs`

- [ ] **Step 1: Extend the structural test for safe animation fallbacks**

Add assertions that `app.js` contains `prefers-reduced-motion`, a canvas `drawImage` call, and a fallback image path. Run `node --test tests/site.test.mjs`; the new assertions must fail before implementation.

- [ ] **Step 2: Implement the animation lifecycle**

Load `personnage.png`, draw it on the fixed canvas using `requestAnimationFrame`, resize for device pixel ratio, and use a single cleanup/resize path. Use GSAP ScrollTrigger for section-based `translate`, scale and slight tilt only. Do not claim body walking, eye tracking, sitting or a real 360-degree body spin. On image/canvas failure, reveal the inline image fallback. For reduced motion, skip ScrollTrigger movement and keep the inline portrait visible.

The constellation rotates its service nodes and redraws connector curves on scroll/resize; pointer hover/focus highlights a node and exposes its text preview. The portrait action button scrolls to the next section and stops at the final section.

- [ ] **Step 3: Run frontend tests and browser checks**

Run: `node --test tests/site.test.mjs`  
Expected: all structural tests pass. In Playwright CLI, test desktop, mobile, keyboard navigation and emulated reduced motion; verify the fixed canvas does not intercept unrelated clicks.

## Task 4: Add SQLite storage functions with tests first

**Files:**
- Create: `tests/chat-store-test.php`
- Create: `api/chat-store.php`
- Test: `tests/chat-store-test.php`

- [ ] **Step 1: Write the failing SQLite behavior tests**

```php
<?php
require __DIR__ . '/../api/chat-store.php';

function check(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = openDatabase(':memory:');
initializeSchema($pdo);
$now = new DateTimeImmutable('2026-12-10T12:00:00Z');
createConversation($pdo, 'conversation-test', $now);
saveMessage($pdo, 'conversation-test', 'user', 'Bonjour', $now);
saveMessage($pdo, 'conversation-test', 'assistant', 'Bonjour !', $now);
check(count(loadMessages($pdo, 'conversation-test')) === 2, 'conversation messages persist');
createConversation($pdo, 'expired-test', $now->modify('-91 days'));
check(purgeExpired($pdo, $now) === 1, '90-day retention removes expired conversations');
check(count(loadMessages($pdo, 'conversation-test')) === 2, 'active conversation remains');
echo "chat-store tests passed\n";
```

- [ ] **Step 2: Run tests to confirm failure**

Run: `php tests/chat-store-test.php`  
Expected: FAIL because `api/chat-store.php` does not exist.

- [ ] **Step 3: Implement the storage contract**

Implement `openDatabase(string $path): PDO`, `initializeSchema(PDO $pdo): void`, `createConversation(PDO $pdo, string $id, DateTimeImmutable $createdAt): void`, `saveMessage(PDO $pdo, string $conversationId, string $role, string $content, DateTimeImmutable $createdAt): void`, `loadMessages(PDO $pdo, string $conversationId, int $limit = 20): array`, and `purgeExpired(PDO $pdo, DateTimeImmutable $now): int`. Use prepared statements, role allow-list `user|assistant`, UTF-8 text, foreign keys and indexes. Expire a conversation when its last activity is older than 90 days.

- [ ] **Step 4: Re-run the storage tests**

Run: `php tests/chat-store-test.php`  
Expected: `chat-store tests passed`.

## Task 5: Add private configuration and the DeepSeek API

**Files:**
- Create: `private/config.example.php`
- Create: `api/bootstrap.php`
- Create: `api/chat-service.php`
- Create: `api/chat.php`
- Create: `api/purge-expired.php`
- Create: `tests/chat-api-test.php`
- Modify: `app.js`
- Test: `tests/chat-api-test.php`

- [ ] **Step 1: Write failing endpoint contract tests**

Write this test harness against `handleChatRequest(array $input, array $config, PDO $pdo, ?callable $transport = null): array`, which returns `['status' => int, 'body' => array]`:

```php
<?php
require __DIR__ . '/../api/chat-store.php';
require __DIR__ . '/../api/chat-service.php';

function same(mixed $expected, mixed $actual, string $message): void {
    if ($expected !== $actual) {
        throw new RuntimeException($message . ': ' . var_export($actual, true));
    }
}

$pdo = openDatabase(':memory:');
initializeSchema($pdo);
$config = [
    'deepseek_api_key' => 'test-key',
    'deepseek_api_url' => 'https://api.deepseek.com/chat/completions',
    'deepseek_model' => 'deepseek-chat',
];
$transport = static fn(string $url, array $headers, array $payload): array => [
    'status' => 200,
    'body' => json_encode(['choices' => [['message' => ['content' => 'Réponse test']]]], JSON_THROW_ON_ERROR),
];
$valid = handleChatRequest(['message' => 'Bonjour'], $config, $pdo, $transport);
same(200, $valid['status'], 'valid chat returns HTTP 200');
same('Réponse test', $valid['body']['reply'], 'provider reply is returned');
same(2, count(loadMessages($pdo, $valid['body']['conversation_id'])), 'both turns persist');
same(400, handleChatRequest([], $config, $pdo, $transport)['status'], 'missing text is rejected');
same(400, handleChatRequest(['message' => str_repeat('x', 5001)], $config, $pdo, $transport)['status'], 'oversized text is rejected');
same(400, handleChatRequest(['message' => 'hi', 'conversation_id' => '../bad'], $config, $pdo, $transport)['status'], 'invalid conversation id is rejected');
same(503, handleChatRequest(['message' => 'Bonjour'], ['deepseek_api_key' => ''], $pdo, $transport)['status'], 'missing key fails closed');
echo "chat-api tests passed\n";
```

- [ ] **Step 2: Run tests to confirm the missing endpoint fails**

Run: `php tests/chat-api-test.php`  
Expected: FAIL because the endpoint/helper functions do not exist.

- [ ] **Step 3: Implement secure server configuration and API behavior**

Load `DCKDEV_CONFIG_PATH` from the environment; fail closed if no private config exists. The secret-free example returns an array with `deepseek_api_key`, `deepseek_api_url`, `deepseek_model`, `database_path`, `admin_password_hash`, and contact placeholders. Default the API URL to `https://api.deepseek.com/chat/completions` and model to `deepseek-chat`.

`api/chat.php` accepts POST JSON containing only `message` and `conversation_id`; create a cryptographically random ID when absent. Validate message length, fetch persisted history, add a fixed DCKDEV system prompt server-side, persist the user turn before the request, call DeepSeek through cURL with connect/overall timeouts, and persist the assistant turn on success. Never accept system messages from the client. Return generic errors without API response bodies, file paths or stack traces. Purge old conversations during requests as a fallback to cron. Apply a rolling cap of 12 requests per minute per anonymous PHP session, storing only timestamps and never an IP address.

- [ ] **Step 4: Implement the browser chat client and safe rendering**

In `app.js`, submit JSON to `/api/chat.php`, retain the conversation ID in `sessionStorage`, render all messages using `textContent`, show a pending state, and restore the typed message when an error occurs. Offer the configured contact links when the API returns a controlled error.

- [ ] **Step 5: Re-run endpoint tests**

Run: `php tests/chat-api-test.php`  
Expected: all request-validation, fake-provider, persistence and configuration-error tests pass without a DeepSeek key.

## Task 6: Implement the protected admin area with tests first

**Files:**
- Create: `admin/auth.php`
- Create: `admin/index.php`
- Create: `admin/login.php`
- Create: `admin/logout.php`
- Create: `admin/export.php`
- Create: `admin/delete.php`
- Create: `tests/admin-test.php`
- Test: `tests/admin-test.php`

- [ ] **Step 1: Write failing auth/CSRF/CSV tests**

Test that a password verifies only against the configured hash, CSRF tokens reject mismatches, message output is HTML-escaped, and CSV cells beginning with `=`, `+`, `-` or `@` are neutralized. Run `php tests/admin-test.php`; expected FAIL because the auth helpers do not exist.

- [ ] **Step 2: Implement auth helpers and tests**

Implement `verifyAdminPassword(string $password, string $hash): bool`, `createCsrfToken(): string`, `validateCsrfToken(string $candidate): bool`, `escapeHtml(string $value): string`, and `safeCsvCell(string $value): string`. Use `password_verify`, `random_bytes`, `hash_equals`, `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`, secure/HttpOnly/SameSite session cookies, and regenerate the session ID after login.

Use this test body:

```php
<?php
require __DIR__ . '/../admin/auth.php';

function check(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$hash = password_hash('admin-test-password', PASSWORD_DEFAULT);
check(verifyAdminPassword('admin-test-password', $hash), 'valid admin password authenticates');
check(!verifyAdminPassword('wrong-password', $hash), 'wrong admin password is rejected');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$token = createCsrfToken();
check(validateCsrfToken($token), 'issued CSRF token is accepted');
check(!validateCsrfToken('not-the-token'), 'wrong CSRF token is rejected');
check(escapeHtml('<script>') === '&lt;script&gt;', 'HTML is escaped');
check(safeCsvCell('=2+2') === "'=2+2", 'CSV formula prefix is neutralized');
echo "admin tests passed\n";
```

- [ ] **Step 3: Implement protected conversation management**

Require a valid session for every admin route. `admin/index.php` lists searchable conversations and last activity; a detail view displays escaped messages; export returns UTF-8 CSV with neutralized formula cells; delete requires POST plus a valid CSRF token and removes the conversation and messages transactionally. Login/logout use POST, and unauthenticated requests redirect to login.

- [ ] **Step 4: Re-run admin tests and protected-route smoke checks**

Run: `php tests/admin-test.php`  
Expected: `admin tests passed`. Start PHP's local server and confirm anonymous `/admin/` redirects, valid login reaches the list, and export/delete reject missing CSRF tokens.

## Task 7: Wire contacts, deployment guide, and full acceptance checks

**Files:**
- Create: `README-DEPLOYMENT.md`
- Modify: `index.html`
- Modify: `app.js`
- Modify: `api/bootstrap.php`
- Test: all test files

- [ ] **Step 1: Centralize contact placeholders**

Add a clearly grouped public `CONTACTS` object at the top of `app.js` for the WhatsApp international number, email and Telegram handle. Set visible `data-contact` links from that object, URL-encode CTA messages, and never expose private backend config values in the page.

- [ ] **Step 2: Document cPanel setup**

Document required PHP extensions (`curl`, `pdo_sqlite`), the private config path, DeepSeek key/model settings, creation of a private writable SQLite directory outside `public_html`, the admin hash command `php -r '$p=getenv("DCKDEV_ADMIN_PASSWORD"); if (!$p) {fwrite(STDERR,"Set DCKDEV_ADMIN_PASSWORD first\\n"); exit(1);} echo password_hash($p, PASSWORD_DEFAULT), PHP_EOL;'`, cron command for the 90-day purge, and the three contact placeholders. Do not include an actual secret.

- [ ] **Step 3: Run the full automated suite**

Run: `node --test tests/site.test.mjs`; `php tests/chat-store-test.php`; `php tests/chat-api-test.php`; `php tests/admin-test.php`; `php tests/rate-limit-test.php`; `php -l api/bootstrap.php`; `php -l api/chat-store.php`; `php -l api/chat-service.php`; `php -l api/rate-limit.php`; `php -l api/chat.php`; `php -l api/purge-expired.php`; `php -l admin/auth.php`; `php -l admin/index.php`; `php -l admin/login.php`; `php -l admin/logout.php`; `php -l admin/export.php`; `php -l admin/delete.php`.  
Expected: all behavior tests pass and every PHP lint command prints `No syntax errors detected`.

- [ ] **Step 4: Run browser acceptance checks**

Serve the root with `php -S 127.0.0.1:8000 -t .`, use Playwright CLI at desktop and mobile viewport, and verify all anchors, theme persistence, section layout, constellation hover/focus, CTA-prefilled chat, privacy notice, offline/error fallback, reduced-motion behavior, and absence of horizontal overflow. Verify `index.html` contains no `<video>` and browser console has no uncaught errors.

- [ ] **Step 5: Verify deployment prerequisites and clearly report remaining credentials**

Run `php -m` and confirm `curl`, `PDO` and `pdo_sqlite` are present locally. State that real DeepSeek replies and cPanel delivery require the user’s private API key and hosting configuration; do not put the key in project files or chat.

## Spec coverage

- Visual direction, six sections, responsive layout, reduced motion and character fallback: Tasks 1–3 and 7.
- DeepSeek API, safe inputs/errors and private credentials: Task 5.
- SQLite conversations, 90-day cleanup and admin operations: Tasks 4, 6 and 7.
- WhatsApp/email/Telegram, contact placeholders and deployment requirements: Tasks 2, 5 and 7.
- Browser acceptance, keyboard use, no `<video>`, canvas click target and XSS-safe message rendering: Tasks 1–3, 5–7.
