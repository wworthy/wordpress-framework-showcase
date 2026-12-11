# WordPress Framework Showcase

A reference WordPress plugin and automation playbook that show how to build CMS features like application code: a thin composition root, single-purpose classes, a REST API with capability checks, shortcodes that escape every output, and repeatable WP-CLI workflows for rolling changes across many sites.

> **Sanitized reference examples.** The plugin was written for this repository. Site names, domains, and paths are placeholders (`example.com`). No client code or data is included.

## Architecture

```mermaid
flowchart TB
    WP[WordPress core hooks] --> Root[mm-framework-showcase.php: Plugin composition root]
    Root -->|rest_api_init| REST[Rest_Controller: mmfs/v1/items]
    Root -->|init| SC[Shortcode_Renderer: mmfs_items]
    Root -->|admin_menu / admin_post| Settings[Settings page + nonce-checked save]
    REST -->|GET public, cached| Query[query_items]
    REST -->|POST edit_posts + X-WP-Nonce| Draft[Create draft post only]
    SC --> Query
    Query --> Cache[(Object cache, 5 min)]
    Query --> DB[(wp_posts / wp_postmeta)]
    CLI[WP-CLI automation] -->|plugin install / activate / option update| Sites[(Many sites)]
```

## Design principles

1. **Composition root, not a god class.** The main file only wires services to hooks.
2. **Validate on input, escape on output.** REST args declare types, ranges, and sanitizers. Templates use `esc_html`, `esc_attr`, and `esc_url` at the point of output.
3. **Every write is authorized twice.** Capability check (`current_user_can`) plus a nonce (`check_admin_referer` for forms, `X-WP-Nonce` for REST).
4. **Automation creates drafts, humans publish.** The API inserts posts as `draft`.
5. **Cheap reads.** Public reads are cached in the object cache and send `Cache-Control`; queries set `no_found_rows`.
6. **Roll out like software.** Test on one staging site, then apply the same WP-CLI script across the fleet with a backup and verification step.

## Walkthrough

* An editor using the block editor calls `POST /wp-json/mmfs/v1/items` with `wp.apiFetch`, which attaches `X-WP-Nonce`. The controller checks `edit_posts`, validates `title` and `url`, and creates a draft.
* After an editor publishes, `[mmfs_items limit="3"]` renders the list. Attributes are whitelisted, class names pass through `sanitize_html_class`, and every value is escaped for its context.
* An admin changes the headline on **Settings > Framework Showcase**. The form posts to `admin-post.php` with a nonce; the handler re-checks `manage_options` and sanitizes before `update_option`.

## Directory map

```
plugin/
  mm-framework-showcase.php            Plugin header, composition root, settings page and handler
  includes/class-rest-controller.php   mmfs/v1/items GET (public, cached) and POST (capability + nonce)
  includes/class-shortcode-renderer.php [mmfs_items] shortcode with whitelisted, escaped attributes
docs/
  architecture.md                      Hook map, security model, trade-offs
  wp-cli-automation.md                 Fleet rollout, backups, verification scripts
```

## Quickstart

```bash
# lint
for f in plugin/*.php plugin/includes/*.php; do php -l "$f"; done

# install into a local or staging site
cp -r plugin /path/to/wp-content/plugins/mm-framework-showcase
wp plugin activate mm-framework-showcase
wp eval 'echo do_shortcode("[mmfs_items limit=\"3\"]");'
curl -s https://staging.example.com/wp-json/mmfs/v1/items?limit=3
```

## Related showcase repositories

| Repository | Focus |
|---|---|
| [engineering-portfolio](https://github.com/wworthy/engineering-portfolio) | Hub: systems architecture and technical leadership |
| [ai-agent-orchestration](https://github.com/wworthy/ai-agent-orchestration) | Multi-agent systems and MCP |
| [cloud-infrastructure-lab](https://github.com/wworthy/cloud-infrastructure-lab) | AWS, Linux, Nginx and DevOps |
| [seo-engineering](https://github.com/wworthy/seo-engineering) | Programmatic SEO and data analytics |
| [wordpress-framework-showcase](https://github.com/wworthy/wordpress-framework-showcase) | CMS architecture and automation |
| [saas-architecture-showcase](https://github.com/wworthy/saas-architecture-showcase) | Multi-tenant applications and API integrations |

## License

MIT. See [LICENSE](LICENSE).
