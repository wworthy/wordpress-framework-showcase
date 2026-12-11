# WP-CLI automation

Patterns for applying the same change safely across many WordPress sites. All hosts and paths below are placeholders.

## Inventory

Keep a plain-text inventory so scripts are reproducible and reviewable:

```text
# sites.txt  (alias  path)
staging   /var/www/staging.example.com/htdocs
site-a    /var/www/site-a.example.com/htdocs
site-b    /var/www/site-b.example.com/htdocs
```

Or use WP-CLI aliases in `~/.wp-cli/config.yml`:

```yaml
@staging:
  ssh: deploy@203.0.113.10/var/www/staging.example.com/htdocs
@site-a:
  ssh: deploy@203.0.113.11/var/www/site-a.example.com/htdocs
@all:
  - @site-a
```

## Rollout sequence

1. **Staging first.** Apply to `@staging`, verify, and record the result.
2. **Backup each site** before changing it.
3. **Apply** the change.
4. **Verify** with a read-only check.
5. **Stop on first failure.** Never continue a fleet rollout past a failing site.

## Example: install and activate this plugin across the fleet

```bash
#!/usr/bin/env bash
set -Eeuo pipefail
PLUGIN_ZIP="${PLUGIN_ZIP:-./mm-framework-showcase.zip}"
SLUG="mm-framework-showcase"

while read -r alias path; do
  [[ -z "${alias:-}" || "$alias" == \#* ]] && continue
  echo "== $alias"
  wp --path="$path" db export "/var/backups/wp/${alias}-$(date +%Y%m%d%H%M).sql" --quiet
  wp --path="$path" plugin install "$PLUGIN_ZIP" --force --activate --quiet
  wp --path="$path" plugin is-active "$SLUG"
  wp --path="$path" eval 'echo do_shortcode("[mmfs_items limit=\"1\"]") !== null ? "render ok\n" : "render failed\n";'
done < sites.txt
```

## Example: idempotent option update

```bash
wp option update mmfs_settings '{"headline":"Featured resources","show_badge":true,"max_items":5}' --format=json --autoload=no
wp option get mmfs_settings --format=json
```

Running it twice leaves the same state, which makes reruns after a partial failure safe.

## Example: controlled core and plugin updates

```bash
wp core check-update
wp plugin list --update=available --fields=name,version,update_version
wp db export /var/backups/wp/pre-update.sql
wp plugin update --all --dry-run          # review first
wp plugin update akismet                  # then update one at a time
wp core verify-checksums
wp plugin verify-checksums --all
```

## Example: search-replace after a domain change

```bash
wp search-replace 'https://old.example.com' 'https://www.example.com' --all-tables --precise --dry-run
wp search-replace 'https://old.example.com' 'https://www.example.com' --all-tables --precise
wp cache flush
```

Always run with `--dry-run` first; `search-replace` handles serialized data correctly, unlike raw SQL.

## Guardrails

* Credentials for SSH and databases come from the operator's agent or a secret manager, never from the script.
* Scripts are committed and reviewed like code.
* Each run logs the alias, the command, and the result so the rollout can be audited.
* Destructive commands (`db reset`, `site empty`, `plugin delete`) are not used in fleet scripts.
