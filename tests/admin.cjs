const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
let ready;
const context = vm.createContext({
	window: {},
	document: {
		getElementById: () => null,
		querySelectorAll: () => [],
		addEventListener: (event, fn) => { if (event === 'DOMContentLoaded') ready = fn; },
	},
});
for (const name of ['shared', 'gallery', 'themes', 'admin']) {
	vm.runInContext(fs.readFileSync(__dirname + '/../admin/assets/js/' + name + '.js', 'utf8'), context);
}
ready();
assert.equal(context.window.AFGPAdmin.escapeHtml('<album>'), '&lt;album&gt;');
console.log('PASS admin modules');
