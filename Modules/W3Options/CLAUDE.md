# W3Options — rules for editing this module

Theme options framework plus the shared form-field renderer. Full reference: `docs/claude/modules/w3options.md`.

## What depends on this module

- Core loads the stored options itself (`App\Models\Configuration::init()`), and Core classes extend/alias classes from here (`app/Lib/BlogOptionsClass.php`, `config/app.php` alias `ThemeOption`). Core cannot run without this folder.
- Both frontend themes, the Core blog/page editors, W3CPT, CustomField and SolarMitra call `ThemeOption::*`.
- So: **do not rename or change the signature of** `ThemeOption::CreateField`, `AttachPageOptions`, `AttachBlogOptions`, `AttachCPTOptions`, `GetPageOptionById`, `GetBlogOptionById`, the `get_*_options()` / `get_social_icons()` functions, the `$w3cms_option` view variable, the `w3options::` view namespace, or the route names `w3options.admin.theme-options` / `w3options.admin.save-theme-options`.

## Structure (legacy layout)

- `Http/Controllers/W3OptionsController.php` — `theme_options`, `theme_options_save`.
- `OptionsClass/ThemeOptionsClass.php` — section and field definitions (PHP arrays built in `setSections()`).
- `OptionsClass/functions.php`, `theme-options-data.php` — global functions and default choice lists; themes override with `_xxx_options()` in `themes/frontend/{theme}/includes/W3Options/theme-options-data.php`.
- `Helpers/ThemeOption.php` — field renderer and accessors.
- `ViewComposers/W3OptionsComposer.php` — builds `$w3cms_option`.
- `Resources/views/...`; admin JS/CSS live in `themes/admin/zenix/public/js/w3options*.js`, wired in `config/dz.php`.
- No models or migrations. `Config/config.php` `option_field_types` is unused.

## Storage rules

- Theme options: one serialized blob per theme in `configurations` (`{theme}_theme_options`). Page/post options: serialized in `page_metas` (`w3_page_options`) / `blog_metas` (`w3_blog_options`).
- Saving replaces the whole blob. Removing or renaming a field id orphans stored values and breaks `config('ThemeOptions.<id>')` readers in themes — search `themes/` and `app/` before renaming.
- Read with `config('ThemeOptions.<id>')`. Options are per theme, not per language.

## Adding or changing a field

1. Add it to the right section in `ThemeOptionsClass.php` with `id`, `type`, `title`, `default`.
2. Use a field type that actually renders (see the list in the reference doc); `section`, `info`, `raw`, `sortable`, `multi_text`, `content` and a few others render nothing or fail.
3. Choice lists: add `get_xxx_options()` with a `function_exists('_xxx_options')` theme override check, plus a default in `theme-options-data.php`.
4. New global functions must be wrapped in `if (!function_exists(...))`.
5. Check both frontend themes for a matching reader.

## Watch out for

- `theme_options_save` validates uploaded files only (`App\Rules\SafeUpload`, stored through `SafeUploadStore`); the other option values are saved unvalidated.
- `unserialize()` is called on stored data without `allowed_classes`; pass `['allowed_classes' => false]` in any new code.
- `CreateField` concatenates values into HTML; escape values with `e()` in new or edited field renderers, and print option values in templates with `{{ }}` unless the field is rich text.
- The `'*'` view composer runs for every rendered view; keep `W3OptionsComposer` and the `ThemeOptionsClass` constructor cheap.
- Never reference AppManager or SolarMitra from here.
