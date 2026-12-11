# Architecture notes

## Hook map

| Hook | Handler | Purpose |
|---|---|---|
| `init` | `Plugin::load_textdomain` | Translations |
| `init` | `Shortcode_Renderer::register` | Register `[mmfs_items]` |
| `rest_api_init` | `Rest_Controller::register_routes` | Register `mmfs/v1/items` |
| `admin_menu` | `Plugin::register_settings_page` | Settings page under Settings |
| `admin_post_mmfs_save_settings` | `Plugin::handle_settings_post` | Nonce- and capability-checked save |
| activation | closure | Create the option with `autoload = false` |

## Security model

| Surface | Authentication | Authorization | Input handling | Output handling |
|---|---|---|---|---|
| `GET /mmfs/v1/items` | None (public) | `__return_true`, read-only data | `limit` typed, 1-20, `absint` | JSON; URLs `esc_url_raw` |
| `POST /mmfs/v1/items` | Cookie + `X-WP-Nonce` or application password | `edit_posts` | `title` sanitized and length-checked, `url` `format: uri` + `esc_url_raw` | Draft only, generic error message |
| Settings form | Admin session | `manage_options` + `check_admin_referer` | `sanitize_settings` | `esc_attr`, `esc_html` |
| Shortcode | Visitor | N/A | Whitelisted attributes, `absint`, `sanitize_html_class` | Context escaping on every value |

Rules applied everywhere:

* Every file starts with an `ABSPATH` guard.
* Never trust `$_POST`/`$_GET`; always `wp_unslash` then sanitize.
* Escape late, at the point of output.
* Error messages do not leak internals.
* No credentials or API keys in plugin code or options that are autoloaded; integrations read secrets from constants defined outside the web root or from the environment.

## Performance

* Object cache for list results with a short TTL; group flush on writes.
* `no_found_rows` and `ignore_sticky_posts` avoid extra queries.
* Options created with autoload off so they do not load on every request.

## Trade-offs

* **Shortcode vs. block.** Shortcodes work in every theme and page builder, which matters for fleets with mixed editors. A block (with the same render callback server-side) is the next step for block-editor-only sites.
* **Public GET.** Public read endpoints are convenient for headless front ends. If the data is not public, change the permission callback to a capability check.
* **Namespace + final classes.** Prevents collisions across many plugins and discourages fragile inheritance; extension happens through filters instead.

## Testing approach

* `php -l` on every file in CI.
* PHPCS with the WordPress Coding Standards ruleset for escaping and sanitization sniffs.
* Integration tests with the WordPress test suite (`WP_UnitTestCase`) for routes and permission callbacks.
