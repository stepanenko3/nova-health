// Loads the built tool (dist/js/tool.js) with real Vue 3, mounts the Inertia page with a mocked
// Nova.request() and fails on any Vue warning or error.
// Run: npm run build && npm test
const { JSDOM } = require("jsdom");
const fs = require("fs");
const path = require("path");
const vm = require("vm");
const assert = require("assert");

const dom = new JSDOM('<!doctype html><div id="app"></div>', { url: "https://nova.test/nova/health", pretendToBeVisual: true });
const win = dom.window;
for (const key of ["window", "document", "Element", "SVGElement", "HTMLElement"]) global[key] = key === "window" ? win : win[key];
const Vue = require("vue/dist/vue.cjs.js");

const results = {
    finishedAt: 1797926400,
    checkResults: [
        { name: "Ssl_laravel.com", label: "Ssl laravel.com", status: "ok", shortSummary: "SSL certificate is valid", notificationMessage: "",
          meta: { domain: "laravel.com", issuer: "R3", expiration_date: "2 months from now", expiration_date_in_days: 61 } },
        { name: "CpuLoad", label: "Cpu Load", status: "failed", shortSummary: "1.5 1.2 0.9", notificationMessage: "The CPU load of the last minute is 1.5",
          meta: { last_minute: 1.5, last_5_minutes: 1.2, last_15_minutes: 0.9 } },
        { name: "OutdatedPackages", label: "Outdated Packages", status: "warning", shortSummary: "Outdated packages: 1", notificationMessage: "",
          meta: { outdated: [{ name: "spatie/laravel-health", version: "1.42.0", latest: "1.43.0" }] } },
    ],
};

let next = () => ({ data: results });
const requests = [];
const Nova = {
    pages: {},
    booting(cb) { cb({ component() {} }, {}); },
    inertia(name, component) { this.pages[name] = component; },
    request: () => ({ get: async (url, config) => { requests.push(JSON.stringify([url, config?.params || {}])); return next(); } }),
};

const ctx = vm.createContext({ window: win, document: win.document, Vue, Nova, console, setTimeout, clearTimeout, Date, Math, Object, JSON, Promise });
ctx.globalThis = ctx; ctx.self = ctx;
vm.runInContext(fs.readFileSync(path.join(__dirname, "../../dist/js/tool.js"), "utf8"), ctx);
global.Nova = Nova;

const settle = async () => { for (let i = 0; i < 10; i++) { await new Promise((r) => setTimeout(r, 0)); await Vue.nextTick(); } };

(async () => {
    assert.ok(Nova.pages.NovaHealth, "registers the NovaHealth Inertia page");

    const problems = [];
    const root = win.document.getElementById("app");
    const app = Vue.createApp(Nova.pages.NovaHealth);
    app.config.globalProperties.__ = (s) => s;
    app.config.warnHandler = (msg) => problems.push(msg);
    app.config.errorHandler = (err) => problems.push(String(err && err.stack));
    app.mount(root);
    await settle();

    let text = root.textContent.replace(/\s+/g, " ");
    assert.strictEqual(requests[0], JSON.stringify(["/nova-vendor/stepanenko3/nova-health", {}]), "first load shows stored results");
    assert.match(text, /Ssl laravel\.com.*Expiration:\s*2 months from now\s*\(61 days\)/);
    assert.match(text, /Load, last minute:\s*1\.5Load/, "CPU load average, not a percentage");
    assert.ok(!text.includes("1.5%"));
    assert.match(text, /spatie\/laravel-health\s*1\.42\.0 -> 1\.43\.0/);
    assert.match(text, /\d\d\/\d\d\/\d{4} \d\d:\d\d/, "finished at");
    assert.strictEqual(root.querySelectorAll("svg").length, 4, "refresh + one status icon per check");

    // The refresh button runs the checks again.
    root.querySelector('[title="Run the checks again"]').click();
    await settle();
    assert.strictEqual(requests[1], JSON.stringify(["/nova-vendor/stepanenko3/nova-health", { fresh: 1 }]));

    // No checks registered: a message instead of an empty page.
    next = () => ({ data: { finishedAt: null, checkResults: [] } });
    root.querySelector('[title="Run the checks again"]').click();
    await settle();
    assert.match(root.textContent, /No health checks are registered\. Register them with Spatie\\Health\\Facades\\Health::checks\(\)\./);

    // Errors are shown.
    next = () => { throw Object.assign(new Error("Request failed"), { response: { data: { message: "This action is unauthorized." } } }); };
    root.querySelector('[title="Run the checks again"]').click();
    await settle();
    assert.match(root.textContent, /This action is unauthorized\./);

    assert.deepStrictEqual(problems, [], "no Vue warnings or errors:\n" + problems.join("\n"));
    console.log(`ok - NovaHealth page: ${results.checkResults.length} checks, refresh, empty and error states`);
    process.exit(0);
})().catch((e) => { console.error(e); process.exit(1); });
