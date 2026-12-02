# Push KennelFlow Core

## GitHub

```bash
cd /Users/randy/wordpress-plugins/KennelPress/kennelflow-core
git push -u origin main
git push origin v0.3.31
gh release create v0.3.31 --title "KennelFlow Core 0.3.31" --notes-file .release/0.3.31.md
```

## WordPress.org

```bash
cd /Users/randy/wordpress-plugins/KennelPress/kennelflow-core
npm run build
VERSION=0.3.31 ./deploy-to-wordpress-org.sh --commit
```

Last published on WordPress.org before this release: **0.3.25** (or earlier trunk). This security release publishes **0.3.31**.
