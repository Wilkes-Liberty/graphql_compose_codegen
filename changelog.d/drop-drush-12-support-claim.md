---
section: Changed
---
Drop Drush 12 from the support claim. Drupal 11 needs Drush 13; Drush 12's published core constraint is Drupal 10 only, so `^12 || ^13` could never resolve 12 against the 11.4 floor. Composer and README now require Drush 13.
