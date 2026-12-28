---
section: Changed
---
Drop the deprecated `drush.services.yml` registrar. `CodegenCommands` now uses Drush's AutowireTrait so Drush 13 discovers and instantiates the command class from `src/Drush/Commands/` without a YAML definition. Command names, options, and output are unchanged.
