---
section: Tests
---
GitHub PHPUnit now fails the job below 75 collected tests (was 30), so a dropped Kernel directory cannot go green. CONTRIBUTING documents the GitHub Actions gate, the MCP test path, and that phpcs uses `phpcs.xml.dist` with coder installed separately. GitLab extra deps no longer pin `graphql_compose` to `^2.1`; Composer already installs the declared `^2.1 || ^3.0` range.
