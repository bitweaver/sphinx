# Sphinx source reference

> Generated from the current checkout and then intended for human review.
> Paths are relative to the package root.

## Inventory summary

| Artifact | Count |
|---|---:|
| PHP files | 9 |
| Smarty templates | 6 |
| JavaScript files | 0 |
| CSS files | 1 |

## Bootstrap and schema artifacts

- `admin/schema_inc.php`
- `includes/bit_setup_inc.php`

## First-party classes and interfaces

- `includes/classes/SphinxSystem.php:21` — `class SphinxSystem extends SphinxClient {`
- `includes/classes/sphinxapi.php:414` — `class SphinxClient`

## Web-facing PHP controllers

- `admin/admin_sphinx_inc.php`
- `admin/schema_inc.php`
- `admin/search.php`
- `admin/upgrade_search_log_unique.php`
- `index.php`

## Declared schema tables

- `sphinx_indexes`
- `sphinx_search_log`

## Plugin and module directories


## Templates

- `templates/admin_sphinx.tpl`
- `templates/admin_sphinx_search.tpl`
- `templates/menu_sphinx.tpl`
- `templates/menu_sphinx_admin.tpl`
- `templates/sphinx_results_inc.tpl`
- `templates/sphinx_search.tpl`

## Reading cautions

- Presence in this inventory does not make a file a supported public API.
- Bundled third-party libraries must be distinguished from package-owned code.
- Base schema files do not prove the migration state of a deployed database.
- Controllers may rely on include files, globals, services, and template callbacks not visible from their filename alone.
