---
section: Changed
---
Drop Drupal 10.6 and 11.3 from the support claim. Drupal 10 is end-of-life ([PSA-2026-12-11](https://www.drupal.org/psa-2026-12-11)) and 11.3 lost security support when 11.5.0 shipped. Floor is Drupal 11.4 / PHP 8.3; the `^11` ceiling still resolves 11.5. Procedural `LegacyHook` / `hook_requirements` bridges and PHPUnit 9.6 `@covers` docblocks went with those legs. GitHub PHPUnit now runs 11.4 and 11 only.
