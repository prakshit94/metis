import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const view = fs.readFileSync(new URL('../../resources/views/trips/index.blade.php', import.meta.url), 'utf8');
let id = 17, fail = false, started = 0;
const ended = [], errors = [];
const button = { disabled: false, classList: { toggle() {} }, replaceChildren(...nodes) { this.label = nodes[1]; } };
const elements = {
  'trip-new': button,
  'trip-start-error': {},
  'trip-start-panel': { showModal() { started++; } },
};
const context = vm.createContext({
  Boolean,
  el: name => elements[name],
  textNode: () => ({setAttribute() {}}),
  document: {createTextNode: text => text},
  api: async () => { if (fail) throw new Error('offline'); return {data: id == null ? null : {id}}; },
  openEnd: async id => ended.push(id),
  openTrip: () => { throw new Error('Must open end form'); },
  customerDropdown() {}, options: async () => {}, searchCustomers: async () => {},
  message: text => errors.push(text),
});
const script = view.slice(view.indexOf('  let activeTripId ='), view.indexOf('  el("trip-start-cancel").onclick')).replace('@json($activeTripId ?? null)', 'null');
vm.runInContext(script, context);
await context.refreshActiveTrip();
assert.equal(button.label, 'End trip');
await button.onclick();
assert.deepEqual(ended, [17]);
assert.equal(started, 0);
console.log('PASS: running trip shows End trip and opens existing end form without starting');
id = null;
await context.refreshActiveTrip();
assert.equal(button.label, 'Start trip');
// Another session starts a trip after rendering the no-active-trip state.
id = 29;
await button.onclick();
assert.deepEqual(ended, [17, 29]);
assert.equal(started, 0);
console.log('PASS: server recheck prevents stale Start trip from opening a duplicate form');
id = null;
await button.onclick();
assert.equal(started, 1);
assert.equal(button.label, 'Start trip');
fail = true;
await button.onclick();
assert.equal(started, 1);
assert.equal(errors.length, 1);
assert.equal(button.disabled, false);
console.log('PASS: start returns after completion and failed active check does not open another form');
assert.match(view, /!empty\(\$activeTripId\) \? 'End trip' : 'Start trip'/);
