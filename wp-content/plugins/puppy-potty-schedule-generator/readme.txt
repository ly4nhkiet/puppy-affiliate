=== Puppy Potty Schedule Generator ===
Contributors: puppypottytraining
Requires at least: 6.1
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Beginner-friendly, veterinary-aligned daily puppy potty, meal, and nap schedule builder. Create reusable forms in WP Admin and place them with a block or a shortcode.

== Description ==

**Puppy Potty Schedule Generator** embeds an interactive, 100% client-side puppy daily routine planner grounded in housebreaking guidelines from the American Kennel Club (AKC), VCA Animal Hospitals, and the Merck Veterinary Manual.

* **Schedule Forms**: create as many forms as you need in **Puppy Schedule → Schedule Forms**. Each form stores a layout, default values (age, meals, wake-up, bedtime, potty location), links and display texts.
* **Block “Puppy Schedule Form”**: insert it in any post, page or widget area and pick a form from the list (preview in the editor).
* **Shortcode**: `[puppy_potty_schedule id="123"]` (optional `class="…"`).
* **Four layouts**:
  1. `checkpoints` — form (age, meals, wake-up, bedtime) + the key daily checkpoints, recalculated when the visitor presses the button.
  2. `compact` — 3-period homepage overview that passes the visitor’s choices to your full guide.
  3. `full` — in-post deep-dive planner with collapsible Morning / Afternoon / Evening periods, Copy and Print.
  4. `page` — full-width 2-column printable planner for a standalone tool page.
* **Theme friendly**: CSS is scoped under `.ppsg-wp-root`; colors and fonts read the active theme’s `theme.json` presets (`--wp--preset--color--brand-green`, `--wp--preset--font-family--heading`…) and fall back to the built-in palette.
* **No sitewide cost**: CSS and JavaScript load only on pages showing a schedule.

== Installation ==

1. Copy the `puppy-potty-schedule-generator` folder to `wp-content/plugins/` (or upload the zip in Plugins → Add New) and activate it.
2. Go to **Puppy Schedule → Schedule Forms → Add New Form**, give the form a title, choose the layout, adjust defaults / texts and **Publish**.
3. In the block editor insert **Puppy Schedule Form** and select the form — or paste the shortcode shown in the form’s sidebar.
4. Optional: **Puppy Schedule → Settings** — global full-plan / print URLs (used when a form leaves them empty) and Google Fonts loading.

== Developer notes ==

* Render API: `PPSG_Schedule_Plugin::render_form( $form_id )`, `PPSG_Schedule_Plugin::render_config( $config )` (keys: `PPSG_Forms::defaults()`).
* Filter `ppsg_load_google_fonts` (bool): return false when the theme already loads Fraunces / Plus Jakarta Sans.
* Legacy shortcodes `[puppy_potty_schedule mode="compact|full|page"]` and `[puppy_potty_schedule_compact]` still work with the built-in texts.
* The legacy theme block `puppy/schedule-planner` is still rendered (checkpoints layout, hidden from the inserter) so existing content keeps working.
* Engine: `assets/engine/` (ES modules). `assets/js/ppsg-frontend.js` = engine + `assets/js/ppsg-widget-src.js` bundled (compact / full / page); `assets/js/ppsg-checkpoints.js` is loaded as an ES module (checkpoints). When editing `ppsg-widget-src.js`, apply the same change to `ppsg-frontend.js`.

== Changelog ==

= 1.1.0 =
* Schedule Forms (post type `ppsg_form`) with per-form layout, defaults, links and texts.
* Block “Puppy Schedule Form” and shortcode attribute `id`.
* New `checkpoints` layout (ported from the puppy theme block “Puppy Daily Schedule”).
* Settings moved to Puppy Schedule → Settings; colors / fonts follow theme.json presets.

= 1.0.0 =
* Initial production release powered by Puppy Potty Logic Engine V1.
