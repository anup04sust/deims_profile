# DEIMS Profile

**Package:** deims  
**Requires:** deims_core  
**Compatible:** Drupal 11, Drupal 12

---

## Overview

`deims_profile` extends the DEIMS platform with user profile management features:

- **Default profile photo** — when a user has not uploaded a picture, a bundled
  default avatar is displayed transparently through both render and template layers.
- **Profile data alteration** — OOP hook implementations alter the user view
  render array, preprocess templates, and enhance the profile edit form.
- **Progressive JS enhancement** — a live photo preview on the edit form and
  client-side attribute handling via `Drupal.behaviors`.

---

## Architecture

All hook implementations follow the **Drupal 11 / 12 attribute-based hook** pattern:
hooks are declared with `#[Hook('hook_name')]` PHP 8 attributes inside a dedicated
class, registered as a tagged service — **no procedural hook functions in `.module`**.

```
deims_profile/
├── deims_profile.info.yml          # Module definition (package: deims)
├── deims_profile.module             # Minimal stub (declare only)
├── deims_profile.services.yml       # DI service registration
├── deims_profile.libraries.yml      # CSS / JS library declarations
├── src/
│   └── Hook/
│       └── ProfileHooks.php         # All hook implementations
├── templates/
│   └── deims-profile-photo.html.twig
└── assets/
    ├── css/
    │   ├── deims-profile.css
    │   └── deims-profile-form.css
    ├── js/
    │   ├── deims-profile.js
    │   └── deims-profile-form.js
    └── images/
        └── default-avatar.png       # Place your default avatar here
```

---

## Hooks Implemented

| Hook | Class method | Purpose |
|---|---|---|
| `hook_user_format_name_alter` | `userFormatNameAlter` | Alter the formatted display name |
| `hook_user_view` | `userView` | Inject default photo render element |
| `hook_user_view_alter` | `userViewAlter` | Add CSS classes and attach library |
| `hook_form_alter` | `formAlter` | Enhance user picture field on forms |
| `hook_theme` | `theme` | Register `deims_profile_photo` theme hook |
| `hook_preprocess_user` | `preprocessUser` | Expose photo URL and flags to templates |

---

## Default Avatar

Place your default avatar image at:

```
deims_profile/assets/images/default-avatar.png
```

The module resolves this path at runtime via `extension.list.module` and
`FileUrlGeneratorInterface`, so it works correctly on both local and CDN setups.

---

## Installation

1. Copy the `deims_profile` folder to `web/modules/custom/`.
2. Ensure `deims_core` is enabled.
3. Place a `default-avatar.png` in `assets/images/`.
4. Enable the module: `drush en deims_profile -y`.
5. Clear caches: `drush cr`.
