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
has an `index_id`. The primary key is `(index_id, search_phrase)`. A repeat
search updates `last_searched`, `last_searched_ip`, and `search_count`. The
first search inserts, with `search_count` left to the column default.

Two requests can both see no row and insert the same phrase. The losing insert
is an already-exists constraint (`sphinx_search_log_pkey`). That case retries
the update and must not be reported as a database failure. Any other insert
failure is still reported.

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
