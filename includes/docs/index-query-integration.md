# Sphinx index and query integration

## Components

- `SphinxClient` in `includes/classes/sphinxapi.php` — bundled protocol client.
- `SphinxSystem` — Bitweaver adapter, index registry, query wrapper, excerpts.
- `sphinx_indexes` — configured index definitions.
- `sphinx_search_log` — query/search logging.
- Search/admin controllers and templates.

The bundled client is third-party-style protocol code. Keep local changes
minimal and separate adapter policy in `SphinxSystem`.

## Query flow

1. Verify `p_sphinx_search`.
2. Normalize query text, index selection, filters, sort, and limits.
3. Resolve only configured/allowed index names.
4. Configure `SphinxClient`.
5. Execute `SphinxSystem::Query()`.
6. Enrich matches through package/Liberty result adapters.
7. Build excerpts.
8. Apply authorization constraints before rendering.
9. Log only according to policy.

Never interpolate an arbitrary request value as an index, attribute, sort
expression, or select expression.

## Index registry

`getIndexList()`, `getIndex()`, `verifyIndex()`, `saveIndex()`, and
`expungeIndex()` manage local index configuration. This registry does not build
or deploy the external Sphinx index by itself; operational configuration must
match names and attributes expected by application queries.

## Liberty integration

Search results identify content, but the index is not an authorization source.
Content may have been deleted, hidden, or permission-changed after indexing.
Result enrichment must load/filter through current Liberty rules.

Counts and excerpts can leak protected content. Apply permission filtering
before displaying either.

## Excerpts

`populateExcerpts()` delegates to Sphinx excerpt generation. Source text may
contain HTML or untrusted content. Escape/render using the established template
contract; do not mark excerpt output safe merely because Sphinx returned it.

## Failures and operations

Connection errors, warnings, empty results, and malformed responses are
distinct. User-facing errors should not expose daemon hosts, ports, index
paths, or protocol detail.

Operational checks should cover:

- Daemon reachability and compatible protocol.
- Configured index existence.
- Index freshness and last successful build.
- Attribute/schema agreement.
- Query latency/timeouts.
- Disk capacity and rotation.

## Search logging

`SphinxSystem::Query()` writes `sphinx_search_log` only when the resolved index
has an `index_id`. The unique key is `(index_id, search_phrase)`. A search
upserts in one statement (`ON CONFLICT` on PostgreSQL, `ON DUPLICATE KEY`
elsewhere) so a concurrent first search of the same phrase does not raise a
duplicate-key error. A new row uses the column default for `search_count`; a
repeat search increments it and stores `last_searched` and `last_searched_ip`.

`ON CONFLICT DO UPDATE` still raises `sphinx_search_log_pkey` when more than
one heap row already shares that key (the unique index then cannot pick a
single target). Collapse extras once per site database with
[admin/upgrade_search_log_unique.php](../../admin/upgrade_search_log_unique.php)
(`--dry_run` counts only). The same statements are in
[admin/upgrade_sphinx_search_log_unique.sql](../../admin/upgrade_sphinx_search_log_unique.sql)
for a psql session. `index.php` and `admin/search.php` refuse an `sidx` that
is not in `getIndexList()`. `Query()` returns false when the index has no
`index_name`. `_Connect()` treats a short searchd version packet as a
connection error.

Query logs can contain personal or sensitive text. Define retention, access,
redaction, and analytics use. Do not log credentials or raw protected content.

## Testing

- Empty, Unicode, quoted, and very long queries.
- Invalid/unauthorized index selection.
- Daemon unavailable/timeout/warning.
- Stale deleted and newly protected content.
- Excerpt escaping.
- Pagination/max result limits.
- Logging disabled/enabled and retention behavior.
