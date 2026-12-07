import assert from 'node:assert/strict';
import fs from 'node:fs';

// Exercise the exact shared positioning, dismissal, focus and cleanup helper.
await import('./user_action_menu.mjs');

const blade = fs.readFileSync('resources/views/customers/index.blade.php', 'utf8');
const source = fs.readFileSync('resources/js/components/customers.js', 'utf8');
const menu = blade.slice(blade.indexOf('x-data="customerActionMenu"'), blade.indexOf('</template>', blade.indexOf('x-data="customerActionMenu"')));
assert.ok(source.includes("Alpine.data('customerActionMenu', createUserActionMenu)"));
assert.ok(menu.includes('<template x-teleport="body">'));
assert.ok(menu.includes('users-action-menu customers-action-menu'));
assert.ok(menu.includes('aria-haspopup="menu"'));
assert.ok(menu.includes('@click="close()"'));
assert.ok(!menu.includes('data-bs-toggle="dropdown"'));
for (const action of ['editCustomer(c)', 'deleteCustomer(c)', 'restoreCustomer(c)', 'forceDeleteCustomer(c)']) {
  assert.ok(menu.includes(action), action);
}
for (const permission of ['customer-view', 'customer-edit', 'customer-delete', 'customer-restore', 'customer-permanent-delete']) {
  assert.ok(menu.includes(`@can('${permission}')`), permission);
}
assert.ok(blade.includes('x-data="customerTable"'));
assert.ok(!blade.includes('x-data="customerTable" x-init="init()"'));
assert.equal((blade.match(/colspan="15"/g) || []).length, 2);
console.log('PASS: customer action menu uses the tested floating helper and retains existing actions and permission gates');
console.log('PASS: customer table initializes once and loading/empty rows span all 15 columns');
