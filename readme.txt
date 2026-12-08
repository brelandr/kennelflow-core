=== KennelFlow Core ===
Contributors: brelandr
Tags: pets, kennel, boarding, hub
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.33
Text Domain: kennelflow-core
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hub foundation for KennelFlow: shared pets/locations, owner-pet linking, contracts for KennelFlow Boarding, Vet, Groom add-ons.

== Description ==

**[Launch the full KennelFlow suite demo on InstaWP](https://app.instawp.io/launch?s=kennelflow&d=v2)** — open a temporary WordPress site with KennelFlow Core, Boarding, Vet, Groom, sample data, and the demo theme. No install on your server.

KennelFlow Core registers the shared data model and owner portal building blocks used by KennelFlow Boarding, KennelFlow Vet, GroomPress, and related plugins.

== Try It Live - Preview This Plugin Instantly ==

**Full KennelFlow suite (InstaWP)**

[Launch KennelFlow on InstaWP](https://app.instawp.io/launch?s=kennelflow&d=v2) — explore boarding, clinic, grooming, owner portal, staff calendar, and sample pets on a pre-configured temporary site. Log in as **admin** / **password** (demo owner: **demoowner** / **password**).

**This plugin only (WordPress Playground)**

Try KennelFlow Core in WordPress Playground without installing anything locally. The blueprint installs the plugin from **WordPress.org**, creates a demo location, two pets, a demo pet owner (**demoowner** / **password**), and sets the site homepage to the owner portal with `[ltkf_dashboard]`. Log in as **admin** / **password** to explore **KennelFlow Hub** in wp-admin.

[Preview on WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/brelandr/kennelflow-core/main/blueprint.json)

The same blueprint ships as `blueprint.json` (repository root) and `assets/blueprints/blueprint.json`. WordPress.org also serves a copy from plugin SVN for directory live preview integration.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/kennelflow-core`, or install the zip through the Plugins screen.
2. Activate the plugin through the Plugins menu.
3. Configure optional integrations (see External Services below).

= Compatibility =

KennelFlow Core is a **companion hub plugin** meant to run alongside **KennelFlow Boarding** and other KennelFlow add-ons. The word “Core” refers to shared pets, locations, owner↔pet mapping, and REST/contracts those plugins build on—not a requirement bundled with WordPress itself. Reviewers and site owners should treat Boarding (and any other KennelFlow spoke you use) as the product-facing feature set; Core supplies the common foundation they expect.

== User guide ==

Full instructions for using KennelFlow Core together with KennelFlow Boarding and KennelFlow Vet (activation order, admin areas, shortcodes, REST overview, Omni-Booking, troubleshooting) are in the repository file **docs/PLATFORM_GUIDE.md** at the KennelFlow package root.

**Staff Permissions matrix**

Under **Pets → Staff Permissions**, users with the `manage_options` capability can view and edit a grid of **KennelFlow-managed** capabilities per WordPress role (for example `kennelflow_vet_edit_emr`, `kennelpress_override_roster`, `groompress_view_commissions`). Core WordPress capabilities such as `delete_plugins` are not exposed in this UI.

REST: `GET` and `PATCH /wp-json/kennelflow/v1/permissions` (authenticated; `manage_options`). `PATCH` accepts JSON body `role`, `capability`, `grant` (boolean) to add or remove a cap on that role.

**Twilio SMS (optional)**

Configure under **Pets → KennelFlow Settings** when you want outbound SMS. KennelFlow can send messages via Twilio’s API for flows such as waitlist “spot opened” notifications and mobile integrations that trigger SMS (see External Services below).

== External Services ==

This plugin does not send your site data to LandTech or third-party servers by default. Optional integrations use WordPress and other plugins on your own site.

* **WooCommerce (optional)** — When WooCommerce is installed and active, KennelFlow Core can create virtual products, attach booking metadata to orders, apply optional surge pricing and deposit/remaining-balance fees at checkout, and let pet owners pay from the `[ltkf_dashboard]` portal. No order or customer data is sent to external APIs by KennelFlow Core itself; processing follows WooCommerce and your payment gateway. See WooCommerce terms: https://woocommerce.com/terms-conditions/ and privacy: https://automattic.com/privacy/

* **WooCommerce Subscriptions (optional)** — The VIP membership discount (KennelFlow Settings) uses subscription status from WooCommerce Subscriptions on your site only (`wcs_user_has_subscription`); no separate API calls. See: https://woocommerce.com/products/woocommerce-subscriptions/ and WooCommerce privacy as above.

* **Outbound webhooks (optional, admin-configured)** — Under KennelFlow → Webhooks & API, you may enter HTTPS URLs (for example Zapier or Make) and choose which events to send. KennelFlow Core POSTs JSON to those URLs you provide. Data leaves your site only to destinations you configure; review each provider’s terms and privacy policy (e.g. Zapier: https://zapier.com/legal/ and https://zapier.com/privacy/).

* **Twilio SMS (optional)** — Under KennelFlow Settings → Twilio SMS, you may enter Account SID, Auth Token, and a From number. When configured, KennelFlow can send SMS via Twilio’s REST API (`api.twilio.com`) from your WordPress server; credentials and message content are transmitted to Twilio per their service. Terms: https://www.twilio.com/legal/tos — Privacy: https://www.twilio.com/legal/privacy

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =

No. Core features work without it. Checkout, deposits, and portal payment buttons require WooCommerce.

= What timezone do booking times use? =

Booking times are stored in UTC and shown in the WordPress site timezone (Settings → General). Facility timezone settings (when present on an add-on) can also drive location-scoped display. Set both to your local IANA zone (for example America/Chicago) so staff and owners see wall-clock times, not raw UTC strings.

== Screenshots ==

1. KennelFlow Hub — quick links to daily work, configuration, and safety tools.
2. Pets — shared pet registry used by all KennelFlow add-ons.
3. Locations — physical sites referenced by kennels, rooms, and bookings.
4. Calendar — weekly occupancy grid with drag-and-drop rescheduling.
5. Staff & Permissions — role capability matrix for KennelFlow features.
6. Pending Records — review and approve owner-uploaded vaccination documents.
7. Daily Reports — send photo updates to owners during active boarding stays.
8. KennelFlow Settings — booking, VIP discount, and optional Twilio SMS options.
9. Revenue — boarding deposits, balances, and optional surge pricing.
10. Webhooks & API — outbound JSON event notifications to HTTPS endpoints.
11. Data Vault — archived medical records after retention policy runs.
12. Client Migration — import owners and pets from a CSV export.
13. Compliance & Security — record retention period and end-of-retention actions.
14. Compliance Rules — required vaccines for facility and boarding stays.
15. System Health — diagnostics for custom tables and related integrations.
16. Demo Data Sandbox — generate or wipe tagged demo content for staging sites.

== Source Files ==

JavaScript bundles in the `build/` directory and CSS in `assets/dist/` are compiled from human-readable source files in `src/` using webpack/esbuild.

To rebuild from source:

1. Navigate to the plugin directory
2. Run: `npm install`
3. Run: `npm run build`

Source files are available in the plugin's `src/` directory and on the public repository.

== Development ==

Unminified JavaScript and CSS sources: https://github.com/brelandr/kennelflow-core — build with `npm install` and `npm run build`.

== Changelog ==

= 0.3.33 =
* Security: The pets and locations REST check now ignores letter case, so a capitalized route can no longer list published pets, locations, or editor notes. Thanks to kta1kri, an independent security researcher focused on coordinated vulnerability disclosure and security audits, for the responsible report.

= 0.3.32 =
* Licensing: G2 site tokens (`ensure_site_activation`) and LandTech `/check-update` package resolution; legacy LMFWC unchanged.

= 0.3.31 =
* Security: require edit_posts (staff) for /wp/v2/kf-pets and /wp/v2/kf-locations; stop anonymous listing of pets, locations, editor content, and owner_name. Owner portal /kennelflow/v1/me/pets is unchanged. Thanks to kta1kri, an independent security researcher focused on coordinated vulnerability disclosure and security audits, for the responsible report.
* Compliance: exclude Pro updater from the WordPress.org zip; externalize React/jsx-runtime in Hub calendar, checkout blocks, report card, permissions matrix, and booking wizard; prefix uninstall table loop variables; Requires at least 6.6 (react-jsx-runtime).

= 0.3.30 =
* Compatibility: WordPress 7.2; Plugin Check — remove Tested up to from plugin header; literal text domains in suite licensing helpers; escape hub calendar shell markup output.

= 0.3.29 =
* Hub calendar: fix missing Hide calendar debug after opting in.

= 0.3.28 =
* Hub calendar: debug panel off by default for admins; Show calendar debug button to opt in (preference stored in the browser).

= 0.3.27 =
* Hub Add booking: rename boarding resource field label from Kennel to Kennel / Room.

= 0.3.26 =
* Booking times: display and edit in the WordPress site timezone (Settings → General); storage remains UTC.
* Owner portal booking table: local Start/End labels and formatted times.
* Hub calendar: week day columns and REST date range use site-local midnights so evening bookings land on the correct local day.

Older entries: see `changelog.txt` in the plugin package.

== Upgrade Notice ==

= 0.3.33 =
Security update: a capitalized REST route can no longer be used to read pets or locations. Thanks to kta1kri for the responsible disclosure.

= 0.3.31 =
Security: Hub pets/locations REST no longer public. Thanks to kta1kri for the responsible disclosure.

= 0.3.29 =
Fix Hide calendar debug after showing the panel.

= 0.3.28 =
Calendar debug panel is opt-in for admins via Show calendar debug.

= 0.3.27 =
Add booking field label is now Kennel / Room.
