<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>API reference</title>
    <style>
        :root { color-scheme: light dark; }
        body { font-family: system-ui, sans-serif; line-height: 1.5; max-width: 52rem; margin: 2rem auto; padding: 0 1rem; }
        h1 { font-size: 1.35rem; }
        h2 { font-size: 1.1rem; margin-top: 2rem; border-bottom: 1px solid color-mix(in srgb, CanvasText 20%, transparent); padding-bottom: 0.25rem; }
        code, pre { font-family: ui-monospace, monospace; font-size: 0.875rem; }
        pre { background: color-mix(in srgb, CanvasText 6%, Canvas); padding: 1rem; overflow-x: auto; border-radius: 6px; }
        table { border-collapse: collapse; width: 100%; margin: 0.75rem 0; font-size: 0.9rem; }
        th, td { text-align: left; border: 1px solid color-mix(in srgb, CanvasText 18%, transparent); padding: 0.5rem 0.65rem; vertical-align: top; }
        th { background: color-mix(in srgb, CanvasText 8%, Canvas); }
        .muted { color: color-mix(in srgb, CanvasText 55%, Canvas); font-size: 0.85rem; margin-top: 0.5rem; }
        .method { font-weight: 600; }
        .get { color: #0a7; }
        .put { color: #c60; }
    </style>
</head>
<body>
    <h1>HTTP API reference</h1>
    <p class="muted">JSON APIs are under the <code>/api</code> prefix. This page is the web route fallback for any other path.</p>

    <h2>Service authentication</h2>
    <p>Every request under <code>/api</code> must include an HTTP header named <code>Master</code> whose value matches the shared secret configured in the service environment (the exact value is not documented here). Omitting the header or sending the wrong value returns <code>403 Forbidden</code>.</p>

    <h2><span class="method get">GET</span> <code>/api/domains</code></h2>
    <p>Paginated list of domains, optionally filtered by domain name. Query parameters (validated by <code>DomainsIndexRequest</code>):</p>
    <table>
        <thead>
            <tr><th>Parameter</th><th>Type</th><th>Rules</th></tr>
        </thead>
        <tbody>
            <tr><td><code>search</code></td><td>string</td><td>Optional. Partial match on <code>domain</code> (SQL <code>LIKE %search%</code>). Max 255 characters.</td></tr>
            <tr><td><code>per_page</code></td><td>integer</td><td>Optional in validation; supply for pagination (e.g. <code>10</code>). When present: min 1, max 100.</td></tr>
            <tr><td><code>page</code></td><td>integer</td><td>Optional in validation; supply for pagination (e.g. <code>1</code>). When present: min 1.</td></tr>
        </tbody>
    </table>
    <p><strong>Example request</strong></p>
    <pre>GET /api/domains?search=example&amp;per_page=10&amp;page=1</pre>
    <p><strong>Example success response</strong> (Laravel paginated resource collection; shape abbreviated):</p>
    <pre>{
  "data": [
    {
      "id": 1,
      "domain": "example.com",
      "nameserver_1": null,
      "nameserver_2": null,
      "nameserver_3": null,
      "nameserver_4": null,
      "mx_record": null,
      "a_record": null,
      "created_at": "…",
      "updated_at": "…",
      "content": null
    }
  ],
  "links": { "first": "…", "last": "…", "prev": null, "next": null },
  "meta": { "current_page": 1, "per_page": 10, "total": 1, … }
}</pre>

    <h2><span class="method put">PUT</span> <code>/api/domains/content</code></h2>
    <p>Bulk create or update <code>domain_contents</code> rows. Send <code>Content-Type: application/json</code>. Body validated by <code>DomainContentUpdateRequest</code>:</p>
    <table>
        <thead>
            <tr><th>Field</th><th>Type</th><th>Rules</th></tr>
        </thead>
        <tbody>
            <tr><td><code>updated_by</code></td><td>integer</td><td>Required. Main-app user id performing the bulk operation. On create it becomes <code>created_by_main_user_id</code>. On update by a different user, that user becomes the new <code>created_by_main_user_id</code> (the previous creator may edit again later). The same user cannot modify content they currently “own” (same <code>created_by_main_user_id</code>).</td></tr>
            <tr><td><code>items</code></td><td>array</td><td>Required, non-empty. Each element is one domain update.</td></tr>
            <tr><td><code>items[].domain_id</code></td><td>integer</td><td>Required. Must exist in <code>domains.id</code>.</td></tr>
            <tr><td><code>items[].content</code></td><td>string</td><td>Required. HTML or text body stored on the row.</td></tr>
        </tbody>
    </table>
    <p><strong>Example request body</strong></p>
    <pre>{
  "updated_by": 2002,
  "items": [
    { "domain_id": 1, "content": "&lt;html&gt;…&lt;/html&gt;" },
    { "domain_id": 2, "content": "Plain text is allowed" }
  ]
}</pre>
    <p><strong>Example success response</strong> (<code>BulkDomainContentUpdateResource</code>):</p>
    <pre>{
  "data": {
    "created": 1,
    "updated": 1,
    "failed": [
      { "domain_id": 99, "message": "Content already exists for this domain by this user." }
    ]
  }
}</pre>
    <p class="muted">Possible <code>failed[].message</code> values include <code>Domain does not exist.</code> and <code>Content already exists for this domain by this user.</code></p>
</body>
</html>
