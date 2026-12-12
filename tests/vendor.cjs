const crypto = require('node:crypto');
const fs = require('node:fs');
const assert = require('node:assert/strict');
for (const [file, digest] of Object.entries(require('./vendor.json'))) {
	const bytes = fs.readFileSync(__dirname + '/../' + file);
	assert.equal(crypto.createHash('sha256').update(bytes).digest('hex'), digest, file);
	console.log('PASS', file);
}
