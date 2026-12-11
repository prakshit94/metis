import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const factories = new Map(), intervals = new Map(), events = new Map();
let nextTimer = 0;
const document = {
  hidden: false,
  documentElement: {},
  querySelector: () => null,
  querySelectorAll: () => [],
  addEventListener(name, handler) {
    if (name === 'alpine:init') handler();
    else events.set('document:' + name, handler);
  },
  removeEventListener(name) { events.delete('document:' + name); },
};
const window = {
  location: { search: '', href: '/admin/users' },
  addEventListener(name, handler) { events.set('window:' + name, handler); },
  removeEventListener(name) { events.delete('window:' + name); },
};
let response = { ok: true, status: 200, data: { data: [], total: 0, last_page: 1, current_page: 1 } };
vm.runInNewContext(fs.readFileSync(new URL('../../resources/js/components/users.js', import.meta.url), 'utf8').replace(/^import .*;\r?\n/gm, ''), {
  Alpine: { data: (name, factory) => factories.set(name, factory) },
  document, window, URLSearchParams, FormData, console, createUserActionMenu() {},
  MutationObserver: class { observe() {} disconnect() {} },
  setInterval(fn, delay) { const id = ++nextTimer; intervals.set(id, { fn, delay }); return id; },
  clearInterval(id) { intervals.delete(id); },
  fetch: async () => ({ ...response, text: async () => JSON.stringify(response.data) }),
});
const table = factories.get('userTable')();
const fixture = { id: 7, name: 'Fixture User', is_active: true, created_at: '2026-12-01T00:00:00Z', updated_at: '2026-12-01T00:00:00Z', last_login_at: '2026-12-11T00:00:00Z', device_type: 'Mobile' };
let mapped = table._mapUser({ ...fixture, is_current_user: true, is_online: false, active_web_sessions: 1 });
assert.equal(mapped.is_current_user, true);
assert.equal(mapped.is_online, true);
assert.equal(mapped.activeLoginSources[0].label, 'Web');
assert.equal(mapped.loginSource, 'Mobile', 'history remains historical, not rewritten by web presence');
mapped = table._mapUser({ ...fixture, is_online: true, active_web_sessions: 1, active_mobile_sessions: 1 });
assert.equal(mapped.activeLoginSources.length, 2);
mapped = table._mapUser({ ...fixture, is_online: true, active_web_sessions: 1, active_mobile_sessions: 0 });
assert.deepEqual(Array.from(mapped.activeLoginSources, source => source.label), ['Web']);
assert.equal(mapped.presenceSourceIcon, 'bi-laptop');
mapped = table._mapUser({ ...fixture, is_online: false, active_web_sessions: 0, active_mobile_sessions: 0 });
assert.equal(mapped.activeLoginSources.length, 0);
assert.equal(mapped.presenceLabel, 'Offline');
assert.equal(mapped.presenceSourceIcon, 'bi-wifi-off', 'offline state never borrows a historical mobile icon');
console.log('PASS: self highlighting, simultaneous channels, mobile logout with web remaining, and offline historical login');

table.$nextTick = fn => fn();
table.initCharts = () => {};
table.clearExistingCharts = () => {};
table.loadRoles = async () => {};
table.initResizeHandler = () => {};
table.fetchRealActivities = () => {};
const realLoadUsers = table.loadUsers;
const loads = [];
table.loadUsers = async options => loads.push(options);
await table.init();
assert.ok([...intervals.values()].some(timer => timer.delay === 30000));
await table._presenceRefreshHandler();
assert.equal(loads.at(-1).background, true);
const beforeHidden = loads.length;
document.hidden = true;
await table._presenceRefreshHandler();
assert.equal(loads.length, beforeHidden);
document.hidden = false;
assert.ok(events.has('window:focus') && events.has('document:visibilitychange'));
table.destroy();
assert.equal(intervals.size, 0);
assert.equal(events.has('window:focus'), false);
assert.equal(events.has('document:visibilitychange'), false);
console.log('PASS: presence refresh, hidden-page suppression and teardown');

table.loadUsers = realLoadUsers;
response = { ok: true, status: 200, data: {
  data: [{ ...fixture, is_current_user: true, is_online: true, active_web_sessions: 1, active_mobile_sessions: 0 }],
  total: 1, last_page: 1, current_page: 1,
} };
await table.loadUsers({ background: true });
assert.equal(table.users[0].is_current_user, true);
assert.deepEqual(Array.from(table.users[0].activeLoginSources, source => source.label), ['Web']);
assert.equal(table.isLoading, false);
console.log('PASS: background directory response replaces stale mobile presence without a loading flash');
table.users = [fixture];
response = { ok: false, status: 503, data: { message: 'Temporary failure' } };
await table.loadUsers({ background: true });
assert.equal(table.users[0], fixture, 'background failure preserves displayed users');
response = { ok: false, status: 401, data: { message: 'Unauthenticated.' } };
await table.loadUsers({ background: true });
assert.equal(window.location.href, '/admin/login');
console.log('PASS: background failures preserve rows; expired authentication redirects to login');
