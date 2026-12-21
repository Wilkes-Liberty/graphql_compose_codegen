---
section: Tests
---
Drop leftover PHPUnit 9 `@group` and `@runTestsInSeparateProcesses` docblock tags from test classes that already use PHPUnit 11 `#[Group]` / `#[RunTestsInSeparateProcesses]` attributes. Suite membership and process isolation are unchanged.
