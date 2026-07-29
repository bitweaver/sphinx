# Sphinx package documentation

> Engineering documentation derived from the source in this package. The
> package's `includes/` directory must be denied to direct HTTP requests.

## Purpose

Sphinx integrates full-text indexing and querying with Liberty content.

## Responsibility

Owns search service registration, index/query adapters, and search result presentation.

## Dependencies

kernel, liberty, themes; an external Sphinx service when enabled.

Dependency direction matters: this package may depend on the packages above;
the dependencies do not thereby depend on this package.

## Boundary

Does not own source content or authorization decisions; results must remain constrained by Liberty permissions.

## Documentation map

- [Architecture](architecture.md) — initialization, components, and request flow.
- [Source reference](source-reference.md) — source-derived files, classes,
  controllers, schema artifacts, plugins, and templates.
- [Development guide](development.md) — safe change workflow, extension points,
  validation, and maintenance guidance.
- [Security](security.md) — trust boundaries and direct-HTTP access requirements.
- [Index and query integration](index-query-integration.md) — Sphinx client,
  index registry, querying, excerpts, permissions, logging, and operations.
