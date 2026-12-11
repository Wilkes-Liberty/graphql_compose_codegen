---
section: Tests
---
GitHub and GitLab extra deps no longer pin `drupal/webform` as `^6.3@RC`. Webform 6.3.0 has been stable since 2026-07-07, so CI matches `require-dev` and still resolves 6.3.x under `prefer-stable`. Kernel tests that create a `text_with_summary` body field enable core's `text_with_summary` module on Drupal 11.5+, where that field type's config schema left the Text module.
