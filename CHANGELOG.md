# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.26.0] - 2026-12-18

- [#210](https://github.com/itk-dev/devops_itksites/pull/210)
  Add the GPU exporter to the services of the host stacks. Link a compose
  project in a dir below an installation, e.g. `htdocs/grafana`, to the
  installation
- [#208](https://github.com/itk-dev/devops_itksites/pull/208)
  New container finding "Old release": a container of a release of a site that
  is not the release that `htdocs` links to. It needs `rootDirRealPath` in the
  docker result of harvester 2.2.0
- [#207](https://github.com/itk-dev/devops_itksites/pull/207)
  Do not give the "No installation" finding to the services of the standard
  hosting stack and the observability stack. Each other container without an
  installation has it, also outside `/data/www`. The Containers tab of the
  server shows a "devops" badge on the services of the host stacks. Link the
  containers of a release dir, e.g. `<site>/releases/1.4.0`, to the
  installation of the site

## [1.25.0] - 2026-12-18

- [#206](https://github.com/itk-dev/devops_itksites/pull/206)
  Show the detail pages in tabs and panels. Each detail page shows the items
  that need action on top, and the badge of a tab counts them
- [#205](https://github.com/itk-dev/devops_itksites/pull/205)
  Process the new `containers` result of harvester 2.x. Show the Docker
  containers of each server on a tab of the server page, with a finding:
  restart loop, ghost project, old project name, orphaned service, no
  installation, not compose or untagged image. The site and installation
  detail pages show the containers in their dir. The dashboard counts the
  containers to clean up
- [#203](https://github.com/itk-dev/devops_itksites/pull/203)
  Show the sections of the dashboard in panels, like the fieldsets on the
  detail pages
- [#201](https://github.com/itk-dev/devops_itksites/pull/201)
  Mark PHP versions as unsupported, insecure or outdated on the site list and
  the dashboard. The new `app:php:check-releases` reads the PHP releases from
  php.net each day. The dashboard reads the end of PHP support from php.net and
  counts the sites on an insecure PHP patch release
- [#200](https://github.com/itk-dev/devops_itksites/pull/200)
  Update PHP to 8.5. Add `#[\Override]` to the overridden test properties, as
  the Rector rules for PHP 8.5 require
- [#202](https://github.com/itk-dev/devops_itksites/pull/202)
  Update guzzlehttp/guzzle to 8.8.1 for a security fix
- [#199](https://github.com/itk-dev/devops_itksites/pull/199)
  Show the full PHP version of docker sites, e.g. 8.4.29, from the `php` and
  `symfony` results. The image name gives the version only when no result has
  it. The semver filters read a version as a prefix: `= 8.4` finds 8.4.29

## [1.24.0] - 2026-12-16

- [#197](https://github.com/itk-dev/devops_itksites/pull/197)
  Show the harvester version of each server on the server list, with a semver
  filter. Sort the harvester version in semver order on the server and
  detection result lists. Show the last contact of a server as relative time
- [#196](https://github.com/itk-dev/devops_itksites/pull/196)
  Count only the advisories that the composer audit of a site reports. A new
  drupal.org advisory shows on a site until its next audit. Update stored
  advisories when Packagist changes them

## [1.23.0] - 2026-12-16

- [#193](https://github.com/itk-dev/devops_itksites/pull/193)
  Show when drupal.org was last checked on the advisory list and in the
  confirmation of "Check drupal.org"
- [#194](https://github.com/itk-dev/devops_itksites/pull/194)
  Update Symfony to 8.2.2 for security fixes
- [#192](https://github.com/itk-dev/devops_itksites/pull/192)
  Check drupal.org every 15 minutes on Wednesdays, the day of Drupal security
  releases. Remove the drupal.org cache, so each check reads drupal.org. The
  `--refresh` option of `app:drupal:check-releases` is gone
- [#191](https://github.com/itk-dev/devops_itksites/pull/191)
  Store the dashboard numbers before the daily purge. Show the trends of the
  last 90 days on the dashboard
- [#190](https://github.com/itk-dev/devops_itksites/pull/190)
  Show a dashboard in place of the server list. It shows the repositories to
  upgrade, security counts, PHP and server end of life, operations problems
  and an inventory. Filter packages by abandoned and package versions by
  insecure
- [#189](https://github.com/itk-dev/devops_itksites/pull/189)
  Remove the advisory marks from #169. Use `composer audit` ignores with a
  confirmed reason instead. The Sites menu pill and the default sort of the
  site list now count all advisories. Sort the advisory list by the newest
  first
- [#187](https://github.com/itk-dev/devops_itksites/pull/187)
  Process the `traefik` results of harvester 2.x. Show the routes of a server
  on the server page, and the routes of a site on the site, installation and
  domain pages. The domain list shows if a domain is public. A `dir` result no
  longer deletes the `traefik` result of its server
- [#186](https://github.com/itk-dev/devops_itksites/pull/186)
  Process the `docker`, `drupal`, `symfony`, `composer` and `php` results of
  harvester 2.x. The results of harvester 1.x are processed as before

## [1.22.0] - 2026-12-15

- [#183](https://github.com/itk-dev/devops_itksites/pull/183)
  Move the agent instructions from `CLAUDE.md` to `AGENTS.md`, and update
  Symfony AI Mate to 0.15
- [#182](https://github.com/itk-dev/devops_itksites/pull/182)
  Replace the deprecated multi-role access control rule, and let PHPStan
  report the use of deprecated code
- [#181](https://github.com/itk-dev/devops_itksites/pull/181)
  Update the Symfony Flex recipes, and replace the deprecated
  `RedirectController` route
- [#180](https://github.com/itk-dev/devops_itksites/pull/180)
  Apply the new Rector rules
- [#179](https://github.com/itk-dev/devops_itksites/pull/179)
  Update Symfony to 8.2 and the other dependencies to the latest minor
  versions, and fix the security advisories in EasyAdmin, API Platform,
  Symfony and Twig
- [#178](https://github.com/itk-dev/devops_itksites/pull/178)
  Add the packages that the code uses directly to `composer.json`
- [#177](https://github.com/itk-dev/devops_itksites/pull/177)
  Accept the `php` and `composer` results of harvester 2.x, and keep the
  `docker`, `drupal` and `symfony` results of harvester 2.x without
  processing them. A result is processed when a handler for its format is
  added

## [1.21.0] - 2026-11-04

- [#175](https://github.com/itk-dev/devops_itksites/pull/175)
  Store long advisory constraints, titles and links in full, so one long
  advisory no longer blocks the others, and mark detection results with the
  advisories they could not store
- [#174](https://github.com/itk-dev/devops_itksites/pull/174)
  Show detection result errors and warnings as readable messages instead of
  JSON, so long messages are no longer cut off

## [1.20.0] - 2026-11-04

- [#172](https://github.com/itk-dev/devops_itksites/pull/172)
  Store the harvester version, errors and warnings sent with detection
  results, and show them on detection results in the admin

## [1.19.0] - 2026-10-26

- [#170](https://github.com/itk-dev/devops_itksites/pull/170)
  Update the docker compose files from the itkdev-docker templates, which
  use the maintained `nginx/nginx-unprivileged` image
- [#169](https://github.com/itk-dev/devops_itksites/pull/169)
  Mark advisories as not affected per git repo, so they stop counting towards
  a site's advisories, and sort sites by their open advisories
- [#168](https://github.com/itk-dev/devops_itksites/pull/168)
  Rewrite the fixtures to cover all content with made-up data shaped like
  production
- [#167](https://github.com/itk-dev/devops_itksites/pull/167)
  Let the latest dir result decide which sites exist, so replays no longer
  revive removed sites or delete live ones, and purge detection results not
  seen for 30 days every night
- [#166](https://github.com/itk-dev/devops_itksites/pull/166)
  Update EasyAdmin to 5.7, which adds the UI Kit at `/admin/_ea_ui_kit` in
  debug mode
- [#165](https://github.com/itk-dev/devops_itksites/pull/165)
  Update Composer packages, including `symfony/expression-language` for
  CVE-2026-109449
- [#164](https://github.com/itk-dev/devops_itksites/pull/164)
  Clear two Doctrine deprecations: pass `SortDirection` to `orderBy()`, and
  run migrations without a transaction, which MariaDB never honoured

## [1.18.0] - 2026-10-19

- [#162](https://github.com/itk-dev/devops_itksites/pull/162)
  Store the registry of docker images, defaulting to Docker Hub, so images
  such as `ghcr.io/docling-project/*` are told apart, and track one tag per
  image and tag regardless of the Compose service name
- [#161](https://github.com/itk-dev/devops_itksites/pull/161)
  Skip and log composer audit advisories for packages the installation does
  not list
- [#160](https://github.com/itk-dev/devops_itksites/pull/160)
  Store git checkout versions such as `11.3.x-dev f509c89` on installations
- [#159](https://github.com/itk-dev/devops_itksites/pull/159)
  Link core modules and submodules to their drupal.org project's package, and
  check drupal/core on drupal.org as a stopgap until the harvester's
  `composer audit` works again

## [1.17.0] - 2026-10-01

- [#157](https://github.com/itk-dev/devops_itksites/pull/157)
  Highlight detection result data with MicroLighter
- [#156](https://github.com/itk-dev/devops_itksites/pull/156)
  Theme Swagger UI for dark mode

## [1.16.0] - 2026-09-30

- [#154](https://github.com/itk-dev/devops_itksites/pull/154)
  Replace Webpack Encore and AssetMapper with Symfony Reprise and Vite
- [#153](https://github.com/itk-dev/devops_itksites/pull/153)
  Copy the server name instead of an ssh link, and load the admin JS and CSS
  on every admin page
- [#152](https://github.com/itk-dev/devops_itksites/pull/152)
  Stop the oasdiff review upload and comment in the API spec workflow
- [#151](https://github.com/itk-dev/devops_itksites/pull/151)
  Drop the CLI login and log in to the mock identity provider as the fixture
  users
- [#150](https://github.com/itk-dev/devops_itksites/pull/150)
  Store server types in lower case and show PROD, STG and GPU in upper case
- [#149](https://github.com/itk-dev/devops_itksites/pull/149)
  Filter the site API collection like the site admin
- [#148](https://github.com/itk-dev/devops_itksites/pull/148)
  Theme ReDoc with the ITK Development palette
- [#147](https://github.com/itk-dev/devops_itksites/pull/147)
  Theme Scalar with the ITK Development palette
- [#146](https://github.com/itk-dev/devops_itksites/pull/146)
  Theme Swagger UI with the ITK Development palette
- [#145](https://github.com/itk-dev/devops_itksites/pull/145)
  Theme EasyAdmin with the ITK Development palette
- [#144](https://github.com/itk-dev/devops_itksites/pull/144)
  Update Composer dependencies, including API Platform 5.0.1 to fix ReDoc on
  OpenAPI 3.2
- [#143](https://github.com/itk-dev/devops_itksites/pull/143)
  Check RabbitMQ health with `nc` every 10s instead of `rabbitmq-diagnostics`
  every second
- [#142](https://github.com/itk-dev/devops_itksites/pull/142)
  Serve JSON-LD, default to 100 items per page and let clients disable
  pagination with `?pagination=false`
- [#140](https://github.com/itk-dev/devops_itksites/pull/140)
  Use `SortDirection` in the service certificate `OrderBy` mapping

- [#139](https://github.com/itk-dev/devops_itksites/pull/139)
  Silence the Yarn 1 `url.parse()` deprecation warning

## [1.15.1] - 2026-09-24

- [#136](https://github.com/itk-dev/devops_itksites/pull/136)
  Fall back to Drupal module versions for `drupal/*` packages when a detection
  result has no Composer packages

## [1.15.0] - 2026-09-23

- [#134](https://github.com/itk-dev/devops_itksites/pull/134)
  Check drupal.org for new releases and advisories from the admin

- [#133](https://github.com/itk-dev/devops_itksites/pull/133)
  Check drupal.org releases every 12 hours with Symfony Scheduler

- [#132](https://github.com/itk-dev/devops_itksites/pull/132)
  Check drupal.org releases with `app:drupal:check-releases` and on the queue

- [#131](https://github.com/itk-dev/devops_itksites/pull/131)
  Record drupal.org release status on Drupal packages and add advisories for
  insecure versions

- [#130](https://github.com/itk-dev/devops_itksites/pull/130)
  Add cached clients for drupal.org release history and security advisories

- [#129](https://github.com/itk-dev/devops_itksites/pull/129)
  Show advisories on Drupal modules and module versions, and the linked
  modules on packages

- [#128](https://github.com/itk-dev/devops_itksites/pull/128)
  Link Drupal modules to their Composer packages on ingest, with an
  `app:drupal:link-packages` backfill command

- [#127](https://github.com/itk-dev/devops_itksites/pull/127)
  Link Drupal modules and module versions to their Composer packages

- [#126](https://github.com/itk-dev/devops_itksites/pull/126)
  Map Drupal module versions to Composer versions

- [#125](https://github.com/itk-dev/devops_itksites/pull/125)
  Add Symfony Language Tools as an optional Claude Code plugin

- [#124](https://github.com/itk-dev/devops_itksites/pull/124)
  Add Symfony AI Mate for coding agents

- [#123](https://github.com/itk-dev/devops_itksites/pull/123)
  Fix the Rector config, apply its changes and run it in CI

- [#122](https://github.com/itk-dev/devops_itksites/pull/122)
  Fix the Claude Code hooks, plugin and permission settings

## [1.14.0] - 2026-09-21

- [#120](https://github.com/itk-dev/devops_itksites/pull/120)
  Filter installations, sites and domains by the hosting provider of the server
  they run on

- [#119](https://github.com/itk-dev/devops_itksites/pull/119)
  Update composer dependencies, including Guzzle 7 → 8, and update the GitHub
  Actions. The two oasdiff steps are pinned to a release instead of `main`

- [#118](https://github.com/itk-dev/devops_itksites/pull/118)
  Update API Platform to 5.0. The exported spec and the API contract are
  unchanged

- [#117](https://github.com/itk-dev/devops_itksites/pull/117)
  Cover the API with tests before the API Platform 5 upgrade: the detection
  result endpoint, access control and error content negotiation

- [#116](https://github.com/itk-dev/devops_itksites/pull/116)
  Fix API errors returning 500 instead of the real status code when the client
  asks for `application/ld+json`

- [#115](https://github.com/itk-dev/devops_itksites/pull/115)
  Update API Platform to 4.4 and clear the remaining framework deprecations.
  The exported spec moves to OpenAPI 3.2.0

- [#114](https://github.com/itk-dev/devops_itksites/pull/114)
  Type the EasyAdmin CRUD controllers as generics and drop the project-wide
  `missingType.generics` ignore that hid them

- [#113](https://github.com/itk-dev/devops_itksites/pull/113)
  Update EasyAdmin to 5.6 and install its agent skill for Claude Code. The skill
  is regenerated by `composer update`; CI fails if it drifts

- [#111](https://github.com/itk-dev/devops_itksites/pull/111)
  Link an installation to a git tag that already exists. A redeployment, or the
  same release on a second server, left the installation pointing at its
  previous tag, which also dropped it out of the repo advisory rollups
- [#108](https://github.com/itk-dev/devops_itksites/pull/108)
  Update composer dependencies: Symfony to 8.1.7, `phpunit/phpunit` 13.3.3 →
  13.3.4 and `firebase/php-jwt` 7.1.0 → 7.1.1, 28 packages in all. No
  security advisories

## [1.13.0] - 2026-09-15

- [#105](https://github.com/itk-dev/devops_itksites/pull/105)
  Make the advisory count on the site index sortable
- [#104](https://github.com/itk-dev/devops_itksites/pull/104)
  Fix 404 on advisory source links: link Drupal sources to drupal.org, and
  render sources from an unknown provider as a label instead of a link
- [#103](https://github.com/itk-dev/devops_itksites/pull/103)
  Update composer dependencies: Symfony to 8.1.6, `doctrine/orm` 3.6.8 → 3.7.1,
  `api-platform/core` 4.3.17 → 4.3.19, 47 packages in all. Drop
  `ocramius/doctrine-batch-utils`, which nothing in the code used

## [1.12.1] - 2026-09-14

- [#101](https://github.com/itk-dev/devops_itksites/pull/101)
  List only LTS releases as Ubuntu server systems: add 26.04 and drop the
  non-LTS 21.04, 23.04 and 25.04. Five servers still recorded as 25.04 are
  migrated to 26.04. Relabel the `deb12` choice as Debian 12
- [#100](https://github.com/itk-dev/devops_itksites/pull/100)
  Added asset compilation to release build

## [1.12.0] - 2026-09-04

- [#99](https://github.com/itk-dev/devops_itksites/pull/99)
  Fix the staging deploy: `composer install` was passed `-no-dev`
- [#98](https://github.com/itk-dev/devops_itksites/pull/98)
  Deprecate OIDC and Service certificates, keeping their data
- [#96](https://github.com/itk-dev/devops_itksites/pull/96)
  Show the Service Agreements monthly price as Danish kroner,
  `12.500,50 kr.`, on index and detail
- [#95](https://github.com/itk-dev/devops_itksites/pull/95)
  Update `vincentlanglet/twig-cs-fixer` to 4.0. Every other dependency is
  already at its latest minor; the remaining majors are held back by their
  dependents
- [#94](https://github.com/itk-dev/devops_itksites/pull/94)
  Use EasyAdmin's own components in the admin templates
  - Replace hand-rolled badge and icon markup with `<twig:ea:Badge>` and
    `<twig:ea:Icon>`, so the admin follows EasyAdmin's theming
  - Drop the unused `AutoBadgeMenuItem`/`AutoBadgeCrudMenuItem` pair: EasyAdmin
    hides a badge whose content is null
  - Set the ITK blue with the theme API instead of overriding EasyAdmin's
    colour variables one by one
  - Load the admin stylesheet again: it was added as `css/admin.css`, a file
    deleted in #81, so every admin page carried a 404 and no ITK styling
- [#93](https://github.com/itk-dev/devops_itksites/pull/93)
  Update composer dependencies, clearing 15 security advisories
  - `api-platform/core` 4.3.7 → 4.3.17, `easycorp/easyadmin-bundle` 5.0.11 → 5.5.1,
    `guzzlehttp/guzzle` 7.10.6 → 7.15.5, `guzzlehttp/psr7` 2.10.4 → 2.13.1
  - Regenerated the API spec: `symfony/yaml` now writes sequence items on their
    own line. No API changes
- [#92](https://github.com/itk-dev/devops_itksites/pull/92) Update openid-connect-bundle to 6.0
  - Bump `itk-dev/openid-connect-bundle` to `^6.0`
  - A failed OIDC callback now raises an error instead of redirecting to the
    identity provider again, so an expired client secret can no longer put the
    site in a login loop
  - Only the provider's callback path is treated as a callback; the configured
    `redirect_uri` covers this, no `callback_path` needed
  - Set `client_secret_expires_at` for the `azure_az` provider from the new
    `AZURE_AZ_OIDC_CLIENT_SECRET_EXPIRES_AT` variable, so the bundle warns
    before the secret expires
  - Render a failed login as a page saying so, instead of an unhandled
    exception, in `OpenIdConnectFailureListener`
  - Add an `oidc_client_secret` health check, so a client secret nearing its
    expiry shows up in `/health/detail` instead of in a login loop
- [#83](https://github.com/itk-dev/devops_itksites/pull/83) 7523: Service agreements
  - Add Project entity top-level Economics project.
  - Add CodeOwner entity
  - Add Leantime integration
- [#91](https://github.com/itk-dev/devops_itksites/pull/91) Health endpoints
  - Add `/health/live`, `/health/ready` and `/health/detail` endpoints
  - Add health checks for database, RabbitMQ transport and detection result freshness
  - Cache check results in a dedicated `cache.health` pool
  - Exclude `^/health` from the firewalls and protect `/health/detail` with `ITKBasicAuth`
- [#90](https://github.com/itk-dev/devops_itksites/pull/90)
  - Fixed user API key migration failing on databases with more than one user
  - Generated an API key for existing users, as users created since already get
  - Added users to the fixtures and a CI job running migrations on a populated
    database
- [#89](https://github.com/itk-dev/devops_itksites/pull/89)
  Added `--rm` to `docker compose run` in prod deployment
- [#88](https://github.com/itk-dev/devops_itksites/pull/88)
  - Let users use the API
  - Add security to detection results API endpoint
  - Add server and site collections API endpoints
- [#80](https://github.com/itk-dev/devops_itksites/pull/80) 5566: Service agreements
  - Add security contract entity with crud controller
  - Add Abstract full crud controller and extend on it in some cases
  - Add economics service and sync action/command for service agreement synchronization
- [#81](https://github.com/itk-dev/devops_itksites/pull/81) 5564: Asset Mapper migration
  - Add Symfony Asset Mapper bundle and importmap
- Add Renovate auto-patch + auto-release pipeline (Phase 1 fork validation)
- [#87](https://github.com/itk-dev/devops_itksites/pull/87) Update `codecov/codecov-action` to v7

## [1.11.2] - 2026-06-02

- [#85](https://github.com/itk-dev/devops_itksites/pull/85)
  Update openid-connect-bundle to 5.0 and Symfony to 8.1
  - Bump `itk-dev/openid-connect-bundle` to `^5.0` (pulls `itk-dev/openid-connect` 5.0)
  - Migrate OIDC authenticator to the new exception marker interface
    `OpenIdConnectExceptionInterface` (5.0 BC: concrete exceptions no longer
    extend `ItkOpenIdConnectException`)
  - Update Symfony to 8.1

## [1.11.1] - 2026-06-01

- [#84](https://github.com/itk-dev/devops_itksites/pull/84)
  Update composer dependencies. Fix for Symfony and Twig CVE's

## [1.11.0] - 2026-05-19

- [#78](https://github.com/itk-dev/devops_itksites/pull/78)
  Update composer dependencies, fix php-cs-fixer deprecation
- [#77](https://github.com/itk-dev/devops_itksites/pull/77)
  Fix SemverFilter: respect value2 with directional operators
- [#76](https://github.com/itk-dev/devops_itksites/pull/76)
  Add server type filter and sort on Installation, Site, Domain
- [#75](https://github.com/itk-dev/devops_itksites/pull/75)
  Add semver-aware filter on every admin version column, make version
  column semver sortable

## [1.10.1] - 2026-05-11

- [#71](https://github.com/itk-dev/devops_itksites/pull/71)
  Update composer dependencies

## [1.10.0] - 2026-04-23

- [#68](https://github.com/itk-dev/devops_itksites/pull/68)
  6667: Update advisories on Detailed site display

- [#68](https://github.com/itk-dev/devops_itksites/pull/68)
  6667: Show sites affected on advisories.

## [1.9.2] - 2026-04-07

- [#67](https://github.com/itk-dev/devops_itksites/pull/67)
  6654: Fix `#[AdminRoute] attribute error, add smoke tests for admin routes
-

## [1.9.1] - 2026-04-07

- [#66](https://github.com/itk-dev/devops_itksites/pull/66)
  6654: Downgrade to PHP 8.4, update composer dependencies

## [1.9.0] - 2026-04-07

- [#64](https://github.com/itk-dev/devops_itksites/pull/64)
  6869: Improve OpenAPI spec with descriptions, examples, and error codes
- [#63](https://github.com/itk-dev/devops_itksites/pull/63)
  6654: Upgrade to PHP 8.5, Symfony 8.0, EasyAdmin 5.x, DoctrineBundle 3.x, PHPUnit 13
- [#62](https://github.com/itk-dev/devops_itksites/pull/62)
  6869: Add claude.md and Claude Code configuration for AI coding agents
- [#58](https://github.com/itk-dev/devops_itksites/pull/58)
  5002: Added export to everything

## [1.8.10] - 2025-07-02

- Fix deprecation warning for "erase credentials"

## [1.8.9] - 2025-07-01

- Update to Symfony 7.3, update composer dependencies
- Fix dependency injection for ExportCrudControllerTrait
- Split config in dev/prod for secrets to only use vault in production

## [1.8.8] - 2025-05-12

- Show server actions inline
- Update composer dependencies

## [1.8.7] - 2025-03-11

- Fix secrets naming in woodpecker file

## [1.8.6] - 2025-03-10

- Update woodpecker config with labels and STG deploy

## [1.8.5] - 2025-02-14

- Change to `composer/semver` to fix advisories mapping

## [1.8.4] - 2025-02-14

- Fix server edit/create bug
- Updated dependencies and api spec

## [1.8.3] - 2025-02-06

- Fix missing "depends" in docker compose
- Fix easyadmin deprecations

## [1.8.2] - 2025-02-06

- Add 'application/ld+json' as allowed format

## [1.8.1] - 2025-02-06

- Increase memory for supervisor container

## [1.8.0] - 2025-02-06

- Upgrade to PHP 8.4
- Upgrade to: Symfony 7.2, Doctrine ORM 3.x / DBAL 4.x, Api-platform 4.0, PhpUnit 11 with dependencies
- Switch to PHPStan
- Added cleanup for detection results
- Refactor rootDir normalization to ensure values are always normalized, fix type errors,
- Fix various values not being set

## [1.7.1] - 2024-11-08

- Added automatic deployment

## [1.7.0] - 2024-10-14

- Switch to using vault bundle
- Upgraded to Symfony 6.4

## [1.6.1] - 2024-06-18

- Updated composer setup
- Added new GPU hosts and Hetzner

## [1.6.0] - 2024-01-16

- [#43](https://github.com/itk-dev/devops_itksites/pull/43)
  Added CSV export
- [#42](https://github.com/itk-dev/devops_itksites/pull/42)
  Add and apply CS fixer rule to enforce strict types on all files.
- [#44](https://github.com/itk-dev/devops_itksites/pull/44)
  Added notes on OIDC

## [1.5.0] - 2023-09-20

- [#40](https://github.com/itk-dev/devops_itksites/pull/40)
  Update to Symfony 6.3. Update dependencies.
- [#39](https://github.com/itk-dev/devops_itksites/pull/39)
  Added OIDC description to Readme, added server type field to OIDC.
- [#38](https://github.com/itk-dev/devops_itksites/pull/38)
  Added "rootDir" normalizer to ensure they match between different types of DetectionResults. Fixes missing sites and domains.

## [1.4.1] - 2023-08-04

- [#36](https://github.com/itk-dev/devops_itksites/pull/36)
  Implemented OIDC code flow and handled target path after login.

## [1.4.0] - 2023-08-01

- [#34](https://github.com/itk-dev/devops_itksites/pull/34)
  Updated properties on OIDC and cleaned up.

## [1.3.0] - 2023-07-27

- Added advisory handler and UI
- Fixed "Integrity constraint violation: 1062 Duplicate entry" errors
- Minor UI styling updates
- Added logo and favicon

## [1.2.2] - 2023-05-26

- Added Debian 11 to OS selections

## [1.2.1] - 2023-05-25

- Fixed hostname for rabbit in docker compose

## [1.2.0] - 2023-05-25

- [#32](https://github.com/itk-dev/devops_itksites/pull/32)
  Refactored message handling to enable async processing
- [#31](https://github.com/itk-dev/devops_itksites/pull/31)
  Updated to API Platform 3.1, updated Symfony
- [#23](https://github.com/itk-dev/devops_itksites/pull/23)
  Service certificates

## [1.0.0] - 2022-09-15

[Unreleased]: https://github.com/itk-dev/devops_itksites/compare/1.26.0...HEAD
[1.26.0]: https://github.com/itk-dev/devops_itksites/compare/1.25.0...1.26.0
[1.25.0]: https://github.com/itk-dev/devops_itksites/compare/1.24.0...1.25.0
[1.24.0]: https://github.com/itk-dev/devops_itksites/compare/1.23.0...1.24.0
[1.23.0]: https://github.com/itk-dev/devops_itksites/compare/1.22.0...1.23.0
[1.22.0]: https://github.com/itk-dev/devops_itksites/compare/1.21.0...1.22.0
[1.21.0]: https://github.com/itk-dev/devops_itksites/compare/1.20.0...1.21.0
[1.20.0]: https://github.com/itk-dev/devops_itksites/compare/1.19.0...1.20.0
[1.19.0]: https://github.com/itk-dev/devops_itksites/compare/1.18.0...1.19.0
[1.18.0]: https://github.com/itk-dev/devops_itksites/compare/1.17.0...1.18.0
[1.17.0]: https://github.com/itk-dev/devops_itksites/compare/1.16.0...1.17.0
[1.16.0]: https://github.com/itk-dev/devops_itksites/compare/1.15.1...1.16.0
[1.15.1]: https://github.com/itk-dev/devops_itksites/compare/1.15.0...1.15.1
[1.15.0]: https://github.com/itk-dev/devops_itksites/compare/1.14.0...1.15.0
[1.14.0]: https://github.com/itk-dev/devops_itksites/compare/1.13.0...1.14.0
[1.13.0]: https://github.com/itk-dev/devops_itksites/compare/1.12.1...1.13.0
[1.12.1]: https://github.com/itk-dev/devops_itksites/compare/1.12.0...1.12.1
[1.12.0]: https://github.com/itk-dev/devops_itksites/compare/1.11.2...1.12.0
[1.11.2]: https://github.com/itk-dev/devops_itksites/compare/1.11.1...1.11.2
[1.11.1]: https://github.com/itk-dev/devops_itksites/compare/1.11.0...1.11.1
[1.11.0]: https://github.com/itk-dev/devops_itksites/compare/1.10.1...1.11.0
[1.10.1]: https://github.com/itk-dev/devops_itksites/compare/1.10.0...1.10.1
[1.10.0]: https://github.com/itk-dev/devops_itksites/compare/1.9.2...1.10.0
[1.9.2]: https://github.com/itk-dev/devops_itksites/compare/1.9.1...1.9.2
[1.9.1]: https://github.com/itk-dev/devops_itksites/compare/1.9.0...1.9.1
[1.9.0]: https://github.com/itk-dev/devops_itksites/compare/1.8.9...1.9.0
[1.8.10]: https://github.com/itk-dev/devops_itksites/compare/1.8.9...1.8.10
[1.8.9]: https://github.com/itk-dev/devops_itksites/compare/1.8.8...1.8.9
[1.8.8]: https://github.com/itk-dev/devops_itksites/compare/1.8.7...1.8.8
[1.8.7]: https://github.com/itk-dev/devops_itksites/compare/1.8.6...1.8.7
[1.8.6]: https://github.com/itk-dev/devops_itksites/compare/1.8.5...1.8.6
[1.8.5]: https://github.com/itk-dev/devops_itksites/compare/1.8.4...1.8.5
[1.8.4]: https://github.com/itk-dev/devops_itksites/compare/1.8.3...1.8.4
[1.8.3]: https://github.com/itk-dev/devops_itksites/compare/1.8.2...1.8.3
[1.8.2]: https://github.com/itk-dev/devops_itksites/compare/1.8.1...1.8.2
[1.8.1]: https://github.com/itk-dev/devops_itksites/compare/1.8.0...1.8.1
[1.8.0]: https://github.com/itk-dev/devops_itksites/compare/1.7.1...1.8.0
[1.7.1]: https://github.com/itk-dev/devops_itksites/compare/1.7.0...1.7.1
[1.7.0]: https://github.com/itk-dev/devops_itksites/compare/1.6.1...1.7.0
[1.6.1]: https://github.com/itk-dev/devops_itksites/compare/1.6.0...1.6.1
[1.6.0]: https://github.com/itk-dev/devops_itksites/compare/1.5.0...1.6.0
[1.5.0]: https://github.com/itk-dev/devops_itksites/compare/1.4.1...1.5.0
[1.4.1]: https://github.com/itk-dev/devops_itksites/compare/1.4.0...1.4.1
[1.4.0]: https://github.com/itk-dev/devops_itksites/compare/1.3.0...1.4.0
[1.3.0]: https://github.com/itk-dev/devops_itksites/compare/1.2.2...1.3.0
[1.2.2]: https://github.com/itk-dev/devops_itksites/compare/1.2.1...1.2.2
[1.2.1]: https://github.com/itk-dev/devops_itksites/compare/1.2.0...1.2.1
[1.2.0]: https://github.com/itk-dev/devops_itksites/compare/1.0.0...1.2.0
[1.0.0]: https://github.com/itk-dev/devops_itksites/releases/tag/1.0.0
