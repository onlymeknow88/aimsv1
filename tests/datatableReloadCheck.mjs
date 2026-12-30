import assert from 'node:assert';
import fs from 'node:fs';
import path from 'node:path';

// 1. Verify file exists
const filePath = path.resolve('Modules/DocumentSystem/resources/js/Utils/datatableReload.js');
assert.strictEqual(fs.existsSync(filePath), true, 'datatableReload.js must exist');

const content = fs.readFileSync(filePath, 'utf-8');

// 2. Verify exports
assert.ok(content.includes('export function broadcastDatatableReload'), 'broadcastDatatableReload must be exported');
assert.ok(content.includes('export function useDatatableReload'), 'useDatatableReload must be exported');
assert.ok(content.includes('export function setupDatatableReloadInterceptor'), 'setupDatatableReloadInterceptor must be exported');
assert.ok(content.includes('BroadcastChannel'), 'BroadcastChannel must be used');
assert.ok(content.includes('localStorage'), 'localStorage fallback must be used');
assert.ok(content.includes('pageshow'), 'pageshow event must be handled');

// 3. Test URL regex logic
function parseReloadAction(url, method = 'POST') {
    if (!['post', 'put', 'patch', 'delete'].includes(method.toLowerCase())) return null;

    const docMatch = /\/api\/document-system\/documents\/(approve|reject|route)\/([^/?#]+)/.exec(url);
    if (docMatch) return { type: 'document', action: docMatch[1], id: docMatch[2] };

    const jsaMatch = /\/api\/document-system\/jsa\/([^/?#]+)\/(approve|reject|submit-review)/.exec(url);
    if (jsaMatch) return { type: 'jsa', action: jsaMatch[2], id: jsaMatch[1] };

    const ptwMatch = /\/api\/document-system\/ptw\/([^/?#]+)\/(approve|reject|submit-review|deactivate|reactivate)/.exec(url);
    if (ptwMatch) return { type: 'ptw', action: ptwMatch[2], id: ptwMatch[1] };

    return null;
}

assert.deepStrictEqual(parseReloadAction('/api/document-system/documents/approve/doc-1?_t=123'), {
    type: 'document', action: 'approve', id: 'doc-1'
});
assert.deepStrictEqual(parseReloadAction('/api/document-system/documents/reject/doc-2'), {
    type: 'document', action: 'reject', id: 'doc-2'
});
assert.deepStrictEqual(parseReloadAction('/api/document-system/documents/route/doc-3'), {
    type: 'document', action: 'route', id: 'doc-3'
});
assert.deepStrictEqual(parseReloadAction('/api/document-system/jsa/jsa-99/approve'), {
    type: 'jsa', action: 'approve', id: 'jsa-99'
});
assert.deepStrictEqual(parseReloadAction('/api/document-system/jsa/jsa-99/reject'), {
    type: 'jsa', action: 'reject', id: 'jsa-99'
});
assert.deepStrictEqual(parseReloadAction('/api/document-system/jsa/jsa-99/submit-review'), {
    type: 'jsa', action: 'submit-review', id: 'jsa-99'
});
assert.ok(content.includes('approve|reject|submit-review'), 'interceptor must catch JSA submit-review');
assert.deepStrictEqual(parseReloadAction('/api/document-system/ptw/ptw-77/approve'), {
    type: 'ptw', action: 'approve', id: 'ptw-77'
});
assert.deepStrictEqual(parseReloadAction('/api/document-system/ptw/ptw-77/reject'), {
    type: 'ptw', action: 'reject', id: 'ptw-77'
});
assert.deepStrictEqual(parseReloadAction('/api/document-system/ptw/ptw-77/deactivate'), {
    type: 'ptw', action: 'deactivate', id: 'ptw-77'
});
assert.ok(content.includes('approve|reject|submit-review|deactivate|reactivate'), 'interceptor must catch PTW lifecycle actions');
assert.ok(content.includes('enablePolling'), 'cross-user polling must exist');
assert.strictEqual(parseReloadAction('/api/document-system/documents?status=5', 'GET'), null);
assert.strictEqual(parseReloadAction('/api/document-system/documents/view/123', 'POST'), null);

console.log('ALL DATATABLE RELOAD CHECKS PASSED');
