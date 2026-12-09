const assert = require('node:assert/strict');
const fs = require('node:fs');
const { join } = require('node:path');
const vm = require('node:vm');

const [root, stored] = process.argv.slice(2);
const source = fs.readFileSync(join(root, 'js/services/api-client.js'), 'utf8');
const context = { window: {}, URL, document: { currentScript: { src: 'http://localhost/js/services/api-client.js' } } };
vm.runInNewContext(source, context);
const renderer = fs.readFileSync(join(root, 'js/services/postulante-vistas.js'), 'utf8');
assert.ok(renderer.includes('esc(item.contenido)'));
assert.equal(context.window.escapeHtml(stored), 'Trae tu portafolio &lt;strong&gt;literal&lt;/strong&gt; &amp; notas.');
console.log('OK');
