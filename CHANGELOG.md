# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- Require Core 1.17.4 or newer within 1.x. Support Guzzle PSR-7 3, PSR HTTP Message 2, Symfony YAML 8 and PHPUnit 10–13 alongside compatible older dependencies.

### Fixed

- Pass the numeric HTTP version to Guzzle when creating custom requests. This fixes request creation with Guzzle PSR-7 3 and preserves the original server parameters.
- Apply the intended timestamp tolerance in the browser tests and update data providers and mock expectations for newer PHPUnit versions.

## [2.0.0-RC4] - 2026-12-30

### Changed

- Require `slothsoft/core` 1.17.3 and `php-ds/php-ds` 2.0.1 or later within their major versions. Upgrade the optional native `ext-ds` extension to 2.x or disable it before updating.
- Farah URLs and their components implement `Ds\Key` in place of `Ds\Hashable`. Equivalent values still share cache entries. Asset child traversal now uses `Ds\Seq` internally.

## [2.0.0-RC3] - 2026-12-30

### Added

- Resolve relative `composer exec farah-asset` paths against the registered Composer root package even when a different module owns the sitemap.
- Expose the merged public settings as XML at [`/current-config`](README.md#configuration-in-xslt). Under `<config>`, each element names its value type and `@name` holds its mapping key. Keep private values out of `config.yaml`.
- Merge optional asset-directory `config.yaml` files in module registration order. Read settings with `Module::getConfig()` or inject them into strategy constructors with `#[InjectConfig]`.

### Changed

- Drop the unused Laminas Router and HTTP dependencies. Module settings now require Symfony YAML.
- Set the fallback authority, sitemap and default page stream under [`slothsoft.farah.routing`](README.md#routing). Registration no longer selects the last module. Remove `makeDefault` and `Module::setDefaultModule()`. The fallback is `slothsoft@farah`.
- Configure HTTP cache lifetimes under [`slothsoft.farah.http.cache`](README.md#http-cache-policy). This replaces `HTTPResponse::cacheDurations()`, `HTTPResponse::inventCacheDuration()` and the legacy `cache-duration` setting.
- Generate sitemap alternate links from `translation.supportedLanguages` for multilingual sites, including v2 sitemaps.
- Configure tracking under `slothsoft.farah.tracking` in `assets/config.yaml`. The request handler now honors `exceptionUris`. See the [tracking migration guide](README.md#tracking).
- Configure translation through `slothsoft.farah.translation`. Linked dictionaries are the default. Sites with legacy markup should opt into `legacy` or `both`. Use `Translator` for custom writers and per-render language overrides. See the [translation migration guide](README.md#translation).
- Construct `UseInstructionCollection`, `LinkInstructionCollection` and `AssetFragmentDOMWriter` with their complete inputs. Link merges now return a new collection. See the [migration guide](README.md#php-api-migration-for-farah-20).
- Supply named streams to `MapResultBuilder` at construction. The stream map and the built-in strategy configuration are fixed for the lifetime of an executable.
- Share manifest strategies within each default asset builder. Separate default module registrations now instantiate independent strategies.

### Fixed

- Preserve the authority and stream of a `farah://` URI in PSR-7 asset requests even when the request uses a generic URI implementation.
- Resolve linked dictionaries without requiring a local `/dictionary`. Limit linked XSLT lookups to each transformation and keep cached translations separate across language changes.
- Preserve standalone links when a document is embedded elsewhere. Parent output includes each inherited link once regardless of rendering order or aliases.
- Resolve relative URL defaults and implicit page domains against the current site and request on each use.
- Keep interrupted asset traversals from caching incomplete child lists. Release submanifest assets when clearing the cache and retain error details without keeping exceptions alive.

## [2.0.0-RC2] - 2026-12-29

### Added

- Use `ManifestVocabulary` for module manifest constants and `FarahUrlStreamIdentifier::createXml()` and `createHtml()` for pooled stream selectors.
- Configure asset references with the optional `reference-resolver` manifest attribute. Stream references can expose another asset's content while keeping the local URL and cache entry.

### Changed

- Remove the unused `<closure>` element from the module 1.1 schema. It had no executable implementation.
- Mark 44 implementation types `@internal`, including built-in manifest strategies, file result builders, link decorators, and stream wrappers. Internal types are excluded from the compatibility guarantee. See the [PHP API migration guide](README.md#php-api-migration-for-farah-20) for replacements for the former `Manifest` constants and `Executable` stream selectors.
- Add `AssetInterface::resolveReference()` for one-step lookup. Custom assets must implement this method. Explicit stream overrides now apply before following a reference to a transformation template.
- Replace `ResultBuilderStrategyInterface::isDifferentFromDefault()` with `normalizeStreamIdentifier()`. Executables handle reference selection internally.
- Remove `FromReferenceExecutableBuilder`, `ProxyInstructionBuilder`, `ProxyResultBuilder` and `ProxyStreamBuilder`. Configure references on assets instead. Direct callers of `AssetStrategies` must supply a reference resolver. See the README for migration instructions.

### Fixed

- Rebuild cached manifests and sub-manifests when the normalized asset format changes, even if the XML files are unchanged.
- Share cached results for equivalent selectors, including XML files with embedded includes and proxies with a named default. Preserve explicit overrides that change a proxy's representation.
- Keep proxy results distinct while sharing the target's cached writers. Expose the selected template's canonical URL and writers through `#xsl-template`.
- Use the canonical real URL as the document URI for default XML representations, including transformed documents and XML parsed from chunks.

## [2.0.0-RC1] - 2026-12-23

### Added

- Add sitemap configuration schema 2.0 and runtime sitemap schema 1.0 (`sfr`). Configuration v2 opts into the runtime namespace; older configurations retain their output vocabulary and schema version.
- Add `FarahUrl::getQueryArguments()` for parsed query arguments, matching `withQueryArguments()`.
- Add enum, enum list, and Farah URL sanitizers for asset filters. Filters can also use Core's nested array fields.

### Changed

- Restrict v2 runtime sitemap output to its schema vocabulary with fixed default-runtime and `sfm` namespace declarations. Preserve defined attributes and `xml:lang`; discard unknown elements, foreign metadata, and non-element content. Remove generic prefix handling and schema-location rewriting; legacy normalization is unchanged.
- Isolate legacy and v2 sitemap normalization in independent `LegacySitemapNormalizer` and `RuntimeSitemapNormalizer` classes. Keep version selection in `SitemapNormalizer` and separate include expansion and regression tests to protect legacy compatibility during runtime optimization.
- Generate v2 runtime sitemaps as escaped XML in one read-only traversal and parse the result once, avoiding intermediate DOM annotations and per-node output construction. Clone input only for include expansion; preserve legacy normalization.
- Give current-sitemap typed `sitemap` and `scheme` arguments. Resolve Kernel defaults during sanitation and include them in canonical executable URLs; default to HTTPS when no supported request scheme is configured. Writers consume those captured inputs without reading Kernel.
- Store Kernel's current sitemap as a `FarahUrl` instead of an asset. Keep the existing static method names, accept URL objects/strings or null, and resolve the complete configured URL, including arguments and stream, when loading its document.
- Separate the stateless sitemap executable builder from `SitemapWriter`, which owns each executable's canonical URL and memoized document shared by XML and JSON representations.
- Demonstrate custom DTO binding in the bundled font-face generator and download example. Font references sanitize to `FarahUrl` values in readonly `FontFaceArguments`; empty references resolve to the generator URL. Download executable and result builders consume readonly `DownloadArchiveArguments` with a separate result-builder instance per executable. Retain canonical arguments for URLs, cache paths, and request serialization.
- Make asset, executable, manifest, and result strategy bundles readonly with promoted constructor properties. Omit the instruction builder to select `NullInstructionBuilder`; explicitly passing null is no longer accepted.
- Make fixed-configuration leaf writers, result builders, and stream adapters readonly; protect constructor-only private settings and mark pipeline cache containers and manifest element construction as internal.
- Mirror source types in unit-test paths, restore existence-test stubs, and keep integration suites under `tests/API`.
- Move expressible parameter types into native signatures, make nullable asset parameters explicit, document source interfaces, and configure PHPUnit tests with attributes and static data providers.
- Run the development test suite on PHPUnit 10.5.
- Require `slothsoft/core` 1.17.1 or newer. Declared nested array fields receive sanitizer defaults, including when input is missing, empty, or invalid.
- For Farah 2.0, filters bind typed sanitizer results to `AssetArgumentsInterface` DTOs and executable builders receive the DTO as a required third argument.
- `FarahUrlArguments` serializes native scalars, `Stringable` objects, backed enums, and nested arrays for both direct callers and asset lookups. Null values encode as empty strings and remain null in DTOs. Float query encoding follows PHP's runtime `precision` setting. Sanitizers define cache identity before DTO binding and executable lookup.
- Sanitize missing asset parameters through `apply(null)` before cache lookup, allowing sanitizers to resolve contextual defaults.
- Make `FarahUrlArguments` readonly and normalize values together with the query string. Empty arrays are omitted recursively, and sparse indices and nested list entries survive a round trip.
- Make Farah URL authorities, paths, and stream identifiers readonly. Authorities reject extra `@` separators, and path fragments are joined and normalized as one path.
- Use the canonical Farah URL string for caching, equality, and hashing. Vendor and module names reject `@`, `/`, `:`, `?`, and `#`. Asset paths reject raw `?` and `#`.
- Inherit context query arguments only for empty and fragment-only Farah URL references. Page routing applies sitemap and request parameters as explicit defaults.

### Fixed

- Capture sitemap and scheme defaults in the bundled sitemap aliases' cache keys so aliases follow Kernel configuration changes.
- Set DOM result document URIs to the resolved Farah URL, preserving shared source documents.
- Expand sitemap includes without releasing their imported root prematurely on PHP 8.2, and canonicalize unused current-sitemap arguments so routing annotations share one derived document.
- Reuse a proxy target's cached result instance, preserving its canonical stream and resolved URL across equivalent references.
- Give current-sitemap documents their canonical Farah URI and clone configured source documents before annotating them. Keep sitemap writer state scoped to each executable.
- Read HTTP response headers from stream metadata in integration tests to avoid PHP 8.5's deprecated response-header variable.
- Give explicit asset arguments priority over manifest-supplied parameters, including explicit empty values.

### Deprecated

- Deprecate `FarahUrl::getArguments()` in favor of `getQueryArguments()`. The old accessor forwards to the new method and returns the same argument object.

## [1.31.0] - 2026-12-06

### Added

- Module registration accepts `makeDefault: false` to keep the current fallback authority. `Module::getDefaultModule()` and `Module::setDefaultModule()` read and select the fallback used when no sitemap is active.

## [1.30.3] - 2026-12-05

### Fixed

- Module 1.1 manifests and generated Farah URLs accept bracket notation in query keys. Generated asset links percent-encode the brackets and retain nested query arguments when requested over HTTP.

## [1.30.2] - 2026-11-29

### Fixed

- Farah request strategies send `X-Content-Type-Options: nosniff` for typed HTTP responses so browsers can display short plain-text chunks as they arrive.

### Changed

- Farah request strategies set `X-Accel-Buffering: yes` for bufferable results and `no` for non-bufferable results. The body sender uses `no` to flush chunks. Callers constructing responses directly can supply the header to `MessageFactory::createServerResponse()`. The factory's `$isBufferable` argument has been removed.

## [1.30.1] - 2026-11-22

### Changed

- File and virtual stream sizes and resolved byte ranges use native PHP integers. Custom stream builders must supply an integer `size` or omit it. HTTP `Range` headers can still contain numbers larger than `PHP_INT_MAX`.

## [1.30.0] - 2026-11-21

### Removed

- Remove Farah's historical work scheduler and its optional dependencies. [Cron tracks the replacement and migration](https://github.com/Faulo/slothsoft-cron/issues/1).

## [1.29.8] - 2026-11-20

### Changed

- Enforce the types documented by the PHPStan cleanup with native PHP declarations; retain PHPDoc for collection element types and array shapes.

- Require `slothsoft/core` 1.16.2 or newer. Use Core's file size and change-time helpers for legacy responses and `FileInfo::readContents()` for file reads.

### Fixed

- Dictionary key sanitization follows the XML `xml:id` character rules for the first and subsequent characters and discards malformed UTF-8 bytes.

- Legacy `HTTPRequest::$protocolRecognised` reports a boolean after parsing the server protocol.

- Legacy file responses use native integer offsets and a single seek for large byte ranges. Range ends past the file size are clipped, and starts outside the file return 416.

- `lookupFileSize()` returns an integer for representable stream sizes. Custom streams can supply an exact decimal size in result statistics.

- Dictionary lookups preserve original text and markup when no language is selected, expose an empty XSLT language string, and continue to honor explicit language overrides.

- Configurable content and transfer codings throw `LogicException` when their required encoding or decoding filter is absent or has been cleared.

- Daemon socket setup and I/O failures report exceptions, JSON encoding failures are explicit, partial writes are completed, and acquired sockets are closed on failure or abandoned iteration.

- DOM consumers report missing required roots explicitly, preserve supported empty documents, and retry sitemap loads after failures instead of caching incomplete results.

- Error documents check stylesheet availability with `file_exists()` without reading its contents, including when assertions are disabled.

- Required asset file reads, hashes, statistics, and temporary response streams report failures with exceptions; JSON body readers reject an unavailable request body; successful empty files and optional missing-file metadata retain their existing behavior.

- Legacy responses report XML serialization and gzip failures explicitly, and sitemap JSON encoding reports invalid input.

- Rebuild manifest caches from XML when cached data is unreadable or invalid, instead of hiding sub-manifest assets behind an empty cached child list.

- Preserve numeric query parameter names during Farah URL serialization and asset parameter filtering, including names with nested array values.
- Failed tracking queries throw an explicit exception instead of being treated as empty results or allowing archive processing to advance past unread records.
- Legacy session cookies accept their default `null` value without passing `null` to PHP's string-only cookie API.

## [1.29.7] - 2026-10-26

### Changed

- Removed the unused `$eventInit` constructor parameter from deprecated `HTTPEvent`.
- Updated minimum dependencies to `guzzlehttp/psr7` 2.13.2, `masterminds/html5` 2.12.0, and `slothsoft/core` 1.15.0.

### Fixed

- `farah://` stat queries for forced download responses return the selected file's statistics, including its size and file mode.
- `farah://` stat queries receiving a non-error HTTP status without a result return empty statistics; error statuses return `false`.
- Sitemap parent traversal stays at the root for paths such as `/..`, redirects to the canonical URI, and safely skips non-element child nodes.
- Forced HTTP download responses now use the standard `attachment` disposition, and result builders can force a response with `HttpDownloadExecutableException`.
- HTTP range responses now parse and resolve byte counts exactly above `PHP_INT_MAX`, stream single ranges without copying the whole source, and honor conditional requests before slicing. Valid multiple ranges are served as full responses.
- Deprecated `HTTPResponse` can seek to file range starts above `PHP_INT_MAX` again.
- Deprecated `HTTPCommand::getMime()` and `getEncoding()` now declare their existing `null` return value explicitly.
- `FarahUrl::createFromComponents()` enforces its documented component types with native unions, rejecting invalid types even when assertions are disabled. Optional path, arguments, and stream identifier components continue to accept `null`.
- Daemon clients and servers process PHP 8 socket objects and stop reading when a peer disconnects.
- Legacy session keys can be generated without request metadata, and tracking page labels are converted to strings under strict typing.

## [1.29.6] - 2026-10-24

### Fixed

- Non-bufferable HTTP responses now preserve their streaming designation, send `X-Accel-Buffering: no`, and flush the active PHP output buffer when supported, followed by the SAPI, after each chunk. Other destinations use `fflush()` on their output stream after each chunk. Existing output buffers remain registered. Bufferable responses do not explicitly flush their destination.

## [1.29.5] - 2026-09-10

### Fixed

- Current sitemap consumers now receive the shared sitemap with the resolved page marked as current.

## [1.29.4] - 2026-09-10

### Fixed

- HTML5 responses omit XML namespace artifacts while preserving namespaced attribute semantics.

## [1.29.3] - 2026-09-09

### Fixed

- Physical HTML and XHTML page assets now honor the selected HTML or XML response stream.
- Generated phpinfo XHTML responses now use the `application/xhtml+xml` media type.

## [1.29.2] - 2026-09-04

### Fixed

- Manifest processing now caches absolute asset paths.
- Farah URLs are extracted correctly.

## [1.29.1] - 2026-09-04

### Fixed

- Manifest caches are invalidated when source timestamps change.
- The kernel returns HTTP 500 when page construction fails.

## [1.29.0] - 2026-09-04

### Added

- Page lookup can select HTML5 as the default response representation.

### Fixed

- HTTPS page requests and generated sitemap URLs are handled correctly.
- The DDEV setup works on ARM64 hosts.

## [1.28.4] - 2026-07-04

### Changed

- Public classes, return types, and API documentation were tightened and completed.

### Removed

- The obsolete LookupRouteStrategy and languageInfo code paths were retired.

## [1.28.3] - 2026-05-13

### Changed

- Project and test tooling were refreshed.

### Fixed

- XHTML output and compatibility cleanup issues were corrected.

## [1.28.2] - 2026-04-02

### Changed

- The minimum supported PHP version was adjusted from 8.3 to 8.2.
- Development dependencies and the PHPUnit baseline were updated.

## [1.28.1] - 2026-04-02

### Changed

- The minimum supported PHP version was raised to 8.3.

## [1.28.0] - 2026-04-02

### Added

- Compatibility updates for PHP 8.5.

### Changed

- The minimum supported PHP version was raised from 7.4 to 8.0.

## [1.27.1] - 2026-03-13

### Fixed

- Nullable declarations and the slothsoft/core dependency were corrected.

## [1.27.0] - 2026-03-12

### Added

- Compatibility with PHP 8.4.

### Fixed

- HTTPS handling was corrected.

## [1.26.32] - 2026-02-08

### Fixed

- Line-based file loading now uses FILE_IGNORE_NEW_LINES correctly.

## [1.26.31] - 2026-02-08

### Fixed

- A deprecated constant was replaced.

## [1.26.30] - 2026-02-08

### Added

- Default lookup behavior for missing values.

## [1.26.29] - 2026-01-25

### Fixed

- Empty parameter values now produce the intended exception.

## [1.26.28] - 2026-01-24

### Fixed

- SplFileInfo handling was corrected.

## [1.26.27] - 2026-01-24

### Fixed

- Request processing was corrected.

## [1.26.26] - 2026-01-20

### Added

- A font-face generator and deterministic sorting.

### Fixed

- FontFaceBuilder output was corrected.

## [1.26.25] - 2026-01-15

### Removed

- DOMWriterFileCacheByUrl was retired in favor of the dependency-aware cache.

## [1.26.24] - 2026-01-15

### Added

- DOMWriterFileCacheWithDependencies.

## [1.26.23] - 2026-01-14

### Fixed

- Sitemap builder caching was corrected.

## [1.26.22] - 2026-01-14

### Fixed

- DOM writer cache filenames are sanitized correctly.

## [1.26.21] - 2026-01-14

### Changed

- Chunk, DOM, file, stream, and string builders now use native writers.

### Fixed

- Sitemap JSON exports were corrected.

## [1.26.20] - 2026-01-14

### Added

- TransformationDOMWriterByUrls and DOMWriterFileCacheByUrl.

### Changed

- Farah URL caching was improved.

### Fixed

- Farah URL fragment access was corrected.

## [1.26.19] - 2026-01-09

### Changed

- HTTP coding was rewritten and chunked transfer encoding was disabled.

## [1.26.18] - 2026-01-06

### Changed

- Stream handling was updated to the newer slothsoft/core APIs.

## [1.26.17] - 2026-01-01

### Fixed

- Only bufferable streams are cached, including chunk-writer results.

## [1.26.16] - 2026-01-01

### Added

- Current-request manifest support.
- FarahUrl can optionally overwrite existing components.

## [1.26.15] - 2025-12-31

### Added

- A constructor for LookupPageStrategy.

### Changed

- Page lookup was moved from Domain into dedicated strategies.

### Fixed

- Page-node and document lookup edge cases were corrected.

## [1.26.14] - 2025-12-30

### Fixed

- ChunkWriterStreamBuilder no longer reads a result twice.

## [1.26.13] - 2025-12-28

### Fixed

- File, chunk, DOM, and file-info stream builders consistently use writers rather than contexts.

## [1.26.12] - 2025-12-18

### Fixed

- FarahUrlArguments correctly handles multidimensional properties.

## [1.26.11] - 2025-12-04

### Added

- Dictionary values can be looked up directly.

## [1.26.10] - 2025-11-30

### Fixed

- fragment-info children are generated correctly.

## [1.26.9] - 2025-11-30

### Added

- A uniqueness constraint to module manifests.

## [1.26.8] - 2025-11-29

### Added

- An initial Bootstrap helper.

### Fixed

- Linked ES modules are marked asynchronous correctly.

## [1.26.7] - 2025-11-24

### Fixed

- Dictionary keys are validated as XML NCNames.

## [1.26.6] - 2025-11-24

### Fixed

- XML schema-location generation was corrected.

## [1.26.5] - 2025-11-23

### Changed

- DOM XPath queries and iterator conversion were optimized.

### Fixed

- The sfs XPath namespace is resolved correctly.

## [1.26.4] - 2025-11-23

### Added

- The sfd:lookup dictionary extension.

## [1.26.3] - 2025-11-23

### Added

- Dictionary key sanitization through xsltSanitizeKey and sfd:sanitize-key.

## [1.26.2] - 2025-11-19

### Fixed

- Stray logging was removed.

## [1.26.1] - 2025-11-19

### Changed

- xsltLookupText now uses dictionary schema version 1.

## [1.26.0] - 2025-11-19

### Added

- Dictionary schema 0.2, dictionary schema version 1, and link-dictionary module instructions.

## [1.25.6] - 2025-11-16

### Added

- Conditional translation when an applicable dictionary exists.

### Fixed

- Dictionary namespace/language selection and exception URLs were corrected.

## [1.25.5] - 2025-11-15

### Fixed

- XSLT include processing was corrected.

## [1.25.4] - 2025-11-13

### Changed

- DOM and SVG template construction no longer relies on appendXML.

### Fixed

- Template namespace output was corrected.

## [1.25.3] - 2025-11-13

### Added

- The includes=embed transformation option.

### Fixed

- XSLT imports and includes are selected correctly.

## [1.25.2] - 2025-11-13

### Added

- Optional transformation decoration/caching and FarahUrlPath::withLastSegment.

### Changed

- Instruction caching moved to executable construction.

### Fixed

- Link extraction and root-only decoration were corrected.

## [1.25.1] - 2025-11-12

### Added

- XSLT templates can accept DOM Node values.

## [1.25.0] - 2025-11-12

### Added

- link-content and completed link-template module instructions.

### Fixed

- BlobDatabase insertions were corrected.

## [1.24.5] - 2025-11-04

### Added

- The sfx:base64-encode XSLT extension.

## [1.24.4] - 2025-11-04

### Added

- IndexedDatabase, ImageDatabase, and BlobDatabase JavaScript modules.

### Fixed

- Filesystem filename detection and CDATA handling were corrected.

## [1.24.3] - 2025-10-30

### Fixed

- UTF-8 content handling was corrected.

## [1.24.2] - 2025-10-30

### Added

- Resource-directory output can include directories.

## [1.24.1] - 2025-10-24

### Fixed

- xsltLookupText uses the correct default module.

## [1.24.0] - 2025-10-24

### Added

- HTML helpers, Farah URL helpers, DOM evaluation, XSLT imports, and asynchronous fragment transformation.

### Changed

- DOM and XSLT JavaScript helpers were reorganized as modules.

### Fixed

- HTML loading, fragment transformation, and asynchronous waiting were corrected.

## [1.23.0] - 2025-10-21

### Added

- Additional XML schema support.

### Changed

- Updated integration with slothsoft/core 1.14 and farah-testing.

## [1.22.2] - 2025-10-18

### Fixed

- Manifest caching was restored.

## [1.22.1] - 2025-10-18

### Added

- Translations are applied only for supported languages.

### Fixed

- XML file loading was corrected.

## [1.22.0] - 2025-10-17

### Added

- Detection of values that differ from their defaults.

## [1.21.29] - 2025-10-16

### Added

- Dictionary XSLT support with key, module, and language selection.

## [1.21.28] - 2025-10-05

### Fixed

- EmptyTransformationException handling was corrected for another transformation path.

## [1.21.27] - 2025-10-05

### Fixed

- EmptyTransformationException handling was corrected.

## [1.21.26] - 2025-10-05

### Fixed

- Filesystem stat warnings are suppressed and handled correctly.

## [1.21.25] - 2025-10-05

### Changed

- Asset-resolution error messages now provide more context.

## [1.21.24] - 2025-10-04

### Fixed

- Manifest cache versioning was corrected.

## [1.21.23] - 2025-10-04

### Added

- id, set-id, and set-href manifest attributes.

## [1.21.22] - 2025-10-03

### Fixed

- Referenced asset names are no longer imported unexpectedly.

## [1.21.21] - 2025-10-03

### Added

- Result::createRealUrl.

## [1.21.20] - 2025-10-03

### Fixed

- Use-instruction naming is normalized correctly.

## [1.21.19] - 2025-10-03

### Added

- Reference normalization and real-URL construction.

### Fixed

- createRealUrl call sites were corrected.

## [1.21.18] - 2025-10-01

### Fixed

- Argument normalization and cascading were corrected.

## [1.21.17] - 2025-09-29

### Added

- The domain-fragment asset.

### Changed

- Stronger internal typing.

## [1.21.16] - 2025-09-29

### Fixed

- Manifest state no longer bleeds between resolutions.

## [1.21.15] - 2025-09-28

### Fixed

- Optional manifest parameters are handled correctly.

## [1.21.14] - 2025-09-28

### Fixed

- HttpDownloadException is supported throughout download resolution.

## [1.21.13] - 2025-09-28

### Changed

- Result-builder typing was strengthened.

### Fixed

- Transformation and proxy result stream handling was corrected.

## [1.21.12] - 2025-09-28

### Fixed

- JSON text-file result handling was corrected.

## [1.21.11] - 2025-09-28

### Changed

- MIME type lookup now uses MimeTypeDictionary.

## [1.21.10] - 2025-09-28

### Added

- SchemaLocator and text-file handling for text and JSON media types.

## [1.21.9] - 2025-09-25

### Fixed

- Referenced URLs are resolved correctly.

## [1.21.8] - 2025-09-25

### Fixed

- Parameters remain available to use and link instructions.

## [1.21.7] - 2025-09-25

### Added

- MapResultBuilder and manifest asset-use support.

### Changed

- Use and link instruction parameter handling was reworked.

## [1.21.6] - 2025-09-24

### Added

- The sfx:id XSLT extension.

## [1.21.5] - 2025-09-23

### Fixed

- HTML link validation only runs for HTML results.

## [1.21.4] - 2025-09-23

### Fixed

- data-dict-replace failures now produce the intended exception.

## [1.21.3] - 2025-09-23

### Fixed

- Relative and Farah URL resolution was corrected.

## [1.21.2] - 2025-09-23

### Added

- Asset-link validation support.

### Changed

- Manifest tag handling was refactored.

## [1.21.1] - 2025-09-22

### Added

- FarahUrlPath::getSegments and FarahUrlPath::createFromSegments.

## [1.21.0] - 2025-09-22

### Added

- Manifest-directory assets, manifest access, and a dedicated FileNotFoundException.

## [1.20.1] - 2025-09-21

### Added

- The graph.xsl transformation asset.

### Changed

- Source formatting was normalized.

## [1.20.0] - 2025-09-20

### Changed

- Selected runtime paths were decoupled from obsolete slothsoft/core APIs.

### Fixed

- Missing-asset warnings were corrected.

## [1.19.5] - 2025-09-19

### Added

- Cache and current-page clearing APIs.

### Fixed

- Page-link validation now clears cached assets and page state correctly.

## [1.19.4] - 2025-09-19

### Added

- Embedded-link assertions.

## [1.19.3] - 2025-09-18

### Fixed

- mailto links are detected correctly.

## [1.19.2] - 2025-09-18

### Deprecated

- The /sites asset was restored as a deprecated alias.

## [1.19.1] - 2025-09-18

### Fixed

- Page-strategy tests and fixtures were corrected.

## [1.19.0] - 2025-09-18

### Added

- SitemapBuilder and current-page node accessors.

### Changed

- The current sitemap asset was renamed.

### Fixed

- Current-page node assignment was corrected.

## [1.18.3] - 2025-09-18

### Changed

- Deprecated threading code was moved to its own source tree.

### Fixed

- Threading namespaces, templates, and build paths were corrected.

## [1.18.2] - 2025-09-17

### Fixed

- Stream stat operations handle false results correctly.

## [1.18.1] - 2025-09-17

### Added

- XInclude processing.

### Fixed

- Asset loading now handles empty transformations and lookup exceptions.

## [1.18.0] - 2025-09-17

### Added

- DOMDocumentDOMWriter.

### Fixed

- The Farah stream wrapper implements file_exists correctly.

## [1.17.0] - 2025-09-13

### Added

- A reusable XML schema asset.

## [1.16.13] - 2025-09-13

### Fixed

- data-* attributes are handled correctly during link validation.

## [1.16.12] - 2025-09-13

### Fixed

- mailto link matching was corrected.

## [1.16.11] - 2025-09-13

### Fixed

- Required manifest fields are detected correctly.

## [1.16.10] - 2025-09-13

### Added

- Validation for more link types and fragment targets.

## [1.16.9] - 2025-09-13

### Added

- Link href validation.

### Changed

- Redundant link checks were removed.

## [1.16.8] - 2025-09-12

### Fixed

- mailto links and URL resolution are handled correctly.

## [1.16.7] - 2025-09-12

### Added

- Domain-aware test caching and clearer lookup diagnostics.

### Changed

- Lookup and page-link validation now share the cache implementation.

### Fixed

- HTTP status, cache-key, and URL decoding issues were corrected.

## [1.16.6] - 2025-09-04

### Added

- Module base-URL lookup and current-sitemap support.

### Changed

- The farah-asset CLI resolves relative references against the module base URL.

## [1.16.5] - 2025-09-04

### Added

- Include trace information to exception output.

## [1.16.4] - 2025-09-03

### Changed

- Project build paths and generated configuration were refreshed.

## [1.16.3] - 2025-09-01

### Changed

- Source formatting and lint cleanup.

## [1.16.2] - 2025-08-15

### Changed

- Public and internal method signatures were cleaned up.

## [1.16.1] - 2025-07-15

### Added

- A Jenkins build pipeline.

### Changed

- Development and generated project files were refreshed.

## [1.16.0] - 2025-07-05

### Added

- XML xsd:token support and fragment-info parameters.

### Changed

- Manifest info elements were cleaned up.

## [1.15.1] - 2025-07-05

### Fixed

- Use and link instructions accept parameters correctly.

## [1.15.0] - 2025-07-05

### Added

- FarahUrlArguments::withoutArgument, use-manifest instructions, and child-only manifest loading.

### Fixed

- Compatibility with ext-ds 1.7.

## [1.14.4] - 2025-07-04

### Changed

- Documentation builds now run only on the main branch.

### Fixed

- Threading polyfill and sockets requirements for the PHP 7.2 build.

## [1.5.3] - 2025-07-04

### Fixed

- The PHP 7.2 maintenance line now declares its sockets requirement.

## [1.5.2] - 2025-07-04

### Fixed

- The PHP 7.2 maintenance line uses the threading polyfill correctly.

## [1.14.3] - 2025-07-04

### Changed

- Generated package and project files were refreshed.

## [1.14.2] - 2025-06-23

### Changed

- Updated integration with slothsoft/core.

### Fixed

- Manifest caches use the real path of manifest.xml.

## [1.14.1] - 2025-06-22

### Fixed

- Inline asset detection was corrected.

## [1.14.0] - 2025-06-22

### Added

- Inline asset detection.

## [1.13.1] - 2025-03-22

### Fixed

- Fragment lookup accepts and returns the intended DOMNode types.

## [1.13.0] - 2025-01-15

### Added

- Page redirects can target external hosts.
- Manifest schema support for the 1.13 release line.

### Fixed

- Schema imports and dependency compatibility were corrected.

## [1.12.7] - 2024-10-30

### Fixed

- Cached values are unserialized safely.

## [1.12.6] - 2024-10-30

### Added

- Dedicated exceptions for newly distinguished failure cases.

## [1.12.5] - 2024-10-30

### Fixed

- Asset initialization and manifest/result caches were corrected.

## [1.12.4] - 2024-10-29

### Added

- PHP 8.1 compatibility.

### Removed

- Threading tests were removed from the main test matrix.

### Fixed

- Traversable handling, configuration fields, polyfills, and core constraints were corrected.

## [1.12.3] - 2024-10-05

### Changed

- Source lint cleanup.

### Fixed

- Package metadata and generated files were updated consistently.

## [1.12.2] - 2024-09-29

### Changed

- Generated package and project files were refreshed.

## [1.12.1] - 2024-09-28

### Changed

- The temporary index entry point was removed and the build pipeline was updated.

### Fixed

- CLI warnings were corrected.

## [1.12.0] - 2024-09-28

### Added

- An index entry point for installed deployments.

## [1.11.4] - 2024-09-24

### Fixed

- Tracking and request logging were corrected.

## [1.11.3] - 2024-09-23

### Changed

- Build files, lock data, and artifact-download automation were updated.

## [1.11.2] - 2024-04-01

### Changed

- Dependency lock data and generated API documentation were refreshed.

## [1.11.1] - 2024-04-01

### Changed

- Dependencies, PHPUnit configuration, and project metadata were refreshed.

## [1.11.0] - 2023-08-28

### Added

- PHP 8.2 compatibility and a compatibility alias.

### Changed

- UTF-8 defaults and dependencies were updated.

## [1.10.0] - 2023-04-02

### Fixed

- Dictionary loading no longer recurses indefinitely.

## [1.9.2] - 2023-02-17

### Changed

- Page coverage, dependencies, and project settings were expanded.

## [1.9.1] - 2022-08-27

### Fixed

- Farah URLs with empty array arguments are handled correctly.

## [1.9.0] - 2022-07-15

### Added

- An authority option to FarahUrl::createFromComponents.

### Changed

- Dependencies and API documentation were updated.

## [1.8.0] - 2022-07-11

### Changed

- The farah-asset and farah-page commands are distributed as executable Composer binaries.

### Fixed

- CLI working-directory, PHP binary, shebang, and error-output handling were corrected.

## [1.7.1] - 2022-07-10

### Fixed

- The configured cache duration is now actually applied.

## [1.7.0] - 2022-07-10

### Changed

- Default HTTP cache durations were reduced and centralized.
- The project license changed to MIT and dependencies were updated.

### Fixed

- CLI PHP-binary lookup and cache behavior were corrected.

## [1.6.1] - 2022-01-21

### Fixed

- Error-domain output conforms to the sitemap schema.

## [1.6.0] - 2022-01-21

### Changed

- The minimum supported PHP version was raised to 7.4.

### Security

- Updated Laminas Router to address GHSA-xx8f-qf9f-5fgw.

## [1.5.1] - 2022-01-21

### Changed

- The sockets extension is now an optional Composer suggestion.

## [1.5.0] - 2022-01-21

### Changed

- Composer dependencies, lock data, and documentation were updated.

### Fixed

- Asset tests and cache-key generation were corrected.

## [1.4.2] - 2022-01-05

### Fixed

- XML schema validation is less greedy.

## [1.4.1] - 2022-01-04

### Added

- PHP 8.0 support, OPTIONS request handling, sockets support, and Process-based command execution.

### Changed

- CI moved from Travis CI to GitHub Actions.

### Fixed

- Output buffers are closed correctly.

## [1.4.0] - 2021-01-03

### Added

- Farah Module Manifest 1.1, Farah Sitemap 1.1, sitemap file assets, and Composer CLI binaries.

### Changed

- Bundled assets were migrated to the versioned schemas.

### Removed

- The daemon CLI script was removed.

### Fixed

- Schema hierarchy and CLI integration were corrected.

## [1.3.1] - 2020-12-30

### Changed

- Obsolete response-length and response-input tracking fields and the legacy log file were removed.

### Fixed

- Content buffering was corrected.

## [1.3.0] - 2020-12-27

### Added

- An isBufferable option for chunk writers.

## [1.2.1] - 2020-12-27

### Fixed

- The farah-asset command works across supported environments.

## [1.2.0] - 2020-12-26

### Added

- The farah-asset and farah-page commands, response output, and an example domain.

## [1.1.3] - 2020-12-26

### Added

- PHP 7.3 and PHP 7.4 support and the farah-url command.

### Fixed

- Invalid HTML entity handling and CLI help output were corrected.

## [1.1.2] - 2020-12-26

### Fixed

- The sitemap template was corrected.

## [1.1.1] - 2020-12-25

### Fixed

- The sitemap template URL was corrected.

## [1.1.0] - 2020-12-25

### Added

- PHP 7.2 support, PHPUnit 8, PSR-4 autoloading, and Travis CI.

### Changed

- Zend Router was replaced with Laminas Router.

### Removed

- The allowed-host mechanism.

### Fixed

- Tracking log backup and key formatting were corrected.

## [1.0.2] - 2019-11-17

### Added

- Request server variables and lookup strategies to tracking data.

### Fixed

- Physical asset validation was tightened.

## [1.0.1] - 2018-10-22

### Added

- A dedicated Farah XSLT XML namespace.

### Changed

- XML result builders now honor Farah URLs and the legacy getAsset.php endpoint was removed.
- The project was relicensed under the WTFPL.

### Fixed

- Document resolution and string typing were corrected.

## [1.0.0] - 2018-08-10

### Added

- Initial stable release of the manifest-driven Farah asset, transformation, response, stream, sitemap, and CLI APIs.

[Unreleased]: https://github.com/Faulo/slothsoft-farah/compare/2.0.0-RC4...HEAD
[2.0.0-RC4]: https://github.com/Faulo/slothsoft-farah/compare/2.0.0-RC3...2.0.0-RC4
[2.0.0-RC3]: https://github.com/Faulo/slothsoft-farah/compare/2.0.0-RC2...2.0.0-RC3
[2.0.0-RC2]: https://github.com/Faulo/slothsoft-farah/compare/2.0.0-RC1...2.0.0-RC2
[2.0.0-RC1]: https://github.com/Faulo/slothsoft-farah/compare/1.31.0...2.0.0-RC1
[1.31.0]: https://github.com/Faulo/slothsoft-farah/compare/1.30.3...1.31.0
[1.30.3]: https://github.com/Faulo/slothsoft-farah/compare/1.30.2...1.30.3
[1.30.2]: https://github.com/Faulo/slothsoft-farah/compare/1.30.1...1.30.2
[1.30.1]: https://github.com/Faulo/slothsoft-farah/compare/1.30.0...1.30.1
[1.30.0]: https://github.com/Faulo/slothsoft-farah/compare/1.29.8...1.30.0
[1.29.8]: https://github.com/Faulo/slothsoft-farah/compare/1.29.7...1.29.8
[1.29.7]: https://github.com/Faulo/slothsoft-farah/compare/1.29.6...1.29.7
[1.29.6]: https://github.com/Faulo/slothsoft-farah/compare/1.29.5...1.29.6
[1.29.5]: https://github.com/Faulo/slothsoft-farah/compare/1.29.4...1.29.5
[1.29.4]: https://github.com/Faulo/slothsoft-farah/compare/1.29.3...1.29.4
[1.29.3]: https://github.com/Faulo/slothsoft-farah/compare/1.29.2...1.29.3
[1.29.2]: https://github.com/Faulo/slothsoft-farah/compare/1.29.1...1.29.2
[1.29.1]: https://github.com/Faulo/slothsoft-farah/compare/1.29.0...1.29.1
[1.29.0]: https://github.com/Faulo/slothsoft-farah/compare/1.28.4...1.29.0
[1.28.4]: https://github.com/Faulo/slothsoft-farah/compare/1.28.3...1.28.4
[1.28.3]: https://github.com/Faulo/slothsoft-farah/compare/1.28.2...1.28.3
[1.28.2]: https://github.com/Faulo/slothsoft-farah/compare/1.28.1...1.28.2
[1.28.1]: https://github.com/Faulo/slothsoft-farah/compare/1.28.0...1.28.1
[1.28.0]: https://github.com/Faulo/slothsoft-farah/compare/1.27.1...1.28.0
[1.27.1]: https://github.com/Faulo/slothsoft-farah/compare/1.27.0...1.27.1
[1.27.0]: https://github.com/Faulo/slothsoft-farah/compare/1.26.32...1.27.0
[1.26.32]: https://github.com/Faulo/slothsoft-farah/compare/1.26.31...1.26.32
[1.26.31]: https://github.com/Faulo/slothsoft-farah/compare/1.26.30...1.26.31
[1.26.30]: https://github.com/Faulo/slothsoft-farah/compare/1.26.29...1.26.30
[1.26.29]: https://github.com/Faulo/slothsoft-farah/compare/1.26.28...1.26.29
[1.26.28]: https://github.com/Faulo/slothsoft-farah/compare/1.26.27...1.26.28
[1.26.27]: https://github.com/Faulo/slothsoft-farah/compare/1.26.26...1.26.27
[1.26.26]: https://github.com/Faulo/slothsoft-farah/compare/1.26.25...1.26.26
[1.26.25]: https://github.com/Faulo/slothsoft-farah/compare/1.26.24...1.26.25
[1.26.24]: https://github.com/Faulo/slothsoft-farah/compare/1.26.23...1.26.24
[1.26.23]: https://github.com/Faulo/slothsoft-farah/compare/1.26.22...1.26.23
[1.26.22]: https://github.com/Faulo/slothsoft-farah/compare/1.26.21...1.26.22
[1.26.21]: https://github.com/Faulo/slothsoft-farah/compare/1.26.20...1.26.21
[1.26.20]: https://github.com/Faulo/slothsoft-farah/compare/1.26.19...1.26.20
[1.26.19]: https://github.com/Faulo/slothsoft-farah/compare/1.26.18...1.26.19
[1.26.18]: https://github.com/Faulo/slothsoft-farah/compare/1.26.17...1.26.18
[1.26.17]: https://github.com/Faulo/slothsoft-farah/compare/1.26.16...1.26.17
[1.26.16]: https://github.com/Faulo/slothsoft-farah/compare/1.26.15...1.26.16
[1.26.15]: https://github.com/Faulo/slothsoft-farah/compare/1.26.14...1.26.15
[1.26.14]: https://github.com/Faulo/slothsoft-farah/compare/1.26.13...1.26.14
[1.26.13]: https://github.com/Faulo/slothsoft-farah/compare/1.26.12...1.26.13
[1.26.12]: https://github.com/Faulo/slothsoft-farah/compare/1.26.11...1.26.12
[1.26.11]: https://github.com/Faulo/slothsoft-farah/compare/1.26.10...1.26.11
[1.26.10]: https://github.com/Faulo/slothsoft-farah/compare/1.26.9...1.26.10
[1.26.9]: https://github.com/Faulo/slothsoft-farah/compare/1.26.8...1.26.9
[1.26.8]: https://github.com/Faulo/slothsoft-farah/compare/1.26.7...1.26.8
[1.26.7]: https://github.com/Faulo/slothsoft-farah/compare/1.26.6...1.26.7
[1.26.6]: https://github.com/Faulo/slothsoft-farah/compare/1.26.5...1.26.6
[1.26.5]: https://github.com/Faulo/slothsoft-farah/compare/1.26.4...1.26.5
[1.26.4]: https://github.com/Faulo/slothsoft-farah/compare/1.26.3...1.26.4
[1.26.3]: https://github.com/Faulo/slothsoft-farah/compare/1.26.2...1.26.3
[1.26.2]: https://github.com/Faulo/slothsoft-farah/compare/1.26.1...1.26.2
[1.26.1]: https://github.com/Faulo/slothsoft-farah/compare/1.26.0...1.26.1
[1.26.0]: https://github.com/Faulo/slothsoft-farah/compare/1.25.6...1.26.0
[1.25.6]: https://github.com/Faulo/slothsoft-farah/compare/1.25.5...1.25.6
[1.25.5]: https://github.com/Faulo/slothsoft-farah/compare/1.25.4...1.25.5
[1.25.4]: https://github.com/Faulo/slothsoft-farah/compare/1.25.3...1.25.4
[1.25.3]: https://github.com/Faulo/slothsoft-farah/compare/1.25.2...1.25.3
[1.25.2]: https://github.com/Faulo/slothsoft-farah/compare/1.25.1...1.25.2
[1.25.1]: https://github.com/Faulo/slothsoft-farah/compare/1.25.0...1.25.1
[1.25.0]: https://github.com/Faulo/slothsoft-farah/compare/1.24.5...1.25.0
[1.24.5]: https://github.com/Faulo/slothsoft-farah/compare/1.24.4...1.24.5
[1.24.4]: https://github.com/Faulo/slothsoft-farah/compare/1.24.3...1.24.4
[1.24.3]: https://github.com/Faulo/slothsoft-farah/compare/1.24.2...1.24.3
[1.24.2]: https://github.com/Faulo/slothsoft-farah/compare/1.24.1...1.24.2
[1.24.1]: https://github.com/Faulo/slothsoft-farah/compare/1.24.0...1.24.1
[1.24.0]: https://github.com/Faulo/slothsoft-farah/compare/1.23.0...1.24.0
[1.23.0]: https://github.com/Faulo/slothsoft-farah/compare/1.22.2...1.23.0
[1.22.2]: https://github.com/Faulo/slothsoft-farah/compare/1.22.1...1.22.2
[1.22.1]: https://github.com/Faulo/slothsoft-farah/compare/1.22.0...1.22.1
[1.22.0]: https://github.com/Faulo/slothsoft-farah/compare/1.21.29...1.22.0
[1.21.29]: https://github.com/Faulo/slothsoft-farah/compare/1.21.28...1.21.29
[1.21.28]: https://github.com/Faulo/slothsoft-farah/compare/1.21.27...1.21.28
[1.21.27]: https://github.com/Faulo/slothsoft-farah/compare/1.21.26...1.21.27
[1.21.26]: https://github.com/Faulo/slothsoft-farah/compare/1.21.25...1.21.26
[1.21.25]: https://github.com/Faulo/slothsoft-farah/compare/1.21.24...1.21.25
[1.21.24]: https://github.com/Faulo/slothsoft-farah/compare/1.21.23...1.21.24
[1.21.23]: https://github.com/Faulo/slothsoft-farah/compare/1.21.22...1.21.23
[1.21.22]: https://github.com/Faulo/slothsoft-farah/compare/1.21.21...1.21.22
[1.21.21]: https://github.com/Faulo/slothsoft-farah/compare/1.21.20...1.21.21
[1.21.20]: https://github.com/Faulo/slothsoft-farah/compare/1.21.19...1.21.20
[1.21.19]: https://github.com/Faulo/slothsoft-farah/compare/1.21.18...1.21.19
[1.21.18]: https://github.com/Faulo/slothsoft-farah/compare/1.21.17...1.21.18
[1.21.17]: https://github.com/Faulo/slothsoft-farah/compare/1.21.16...1.21.17
[1.21.16]: https://github.com/Faulo/slothsoft-farah/compare/1.21.15...1.21.16
[1.21.15]: https://github.com/Faulo/slothsoft-farah/compare/1.21.14...1.21.15
[1.21.14]: https://github.com/Faulo/slothsoft-farah/compare/1.21.13...1.21.14
[1.21.13]: https://github.com/Faulo/slothsoft-farah/compare/1.21.12...1.21.13
[1.21.12]: https://github.com/Faulo/slothsoft-farah/compare/1.21.11...1.21.12
[1.21.11]: https://github.com/Faulo/slothsoft-farah/compare/1.21.10...1.21.11
[1.21.10]: https://github.com/Faulo/slothsoft-farah/compare/1.21.9...1.21.10
[1.21.9]: https://github.com/Faulo/slothsoft-farah/compare/1.21.8...1.21.9
[1.21.8]: https://github.com/Faulo/slothsoft-farah/compare/1.21.7...1.21.8
[1.21.7]: https://github.com/Faulo/slothsoft-farah/compare/1.21.6...1.21.7
[1.21.6]: https://github.com/Faulo/slothsoft-farah/compare/1.21.5...1.21.6
[1.21.5]: https://github.com/Faulo/slothsoft-farah/compare/1.21.4...1.21.5
[1.21.4]: https://github.com/Faulo/slothsoft-farah/compare/1.21.3...1.21.4
[1.21.3]: https://github.com/Faulo/slothsoft-farah/compare/1.21.2...1.21.3
[1.21.2]: https://github.com/Faulo/slothsoft-farah/compare/1.21.1...1.21.2
[1.21.1]: https://github.com/Faulo/slothsoft-farah/compare/1.21.0...1.21.1
[1.21.0]: https://github.com/Faulo/slothsoft-farah/compare/1.20.1...1.21.0
[1.20.1]: https://github.com/Faulo/slothsoft-farah/compare/1.20.0...1.20.1
[1.20.0]: https://github.com/Faulo/slothsoft-farah/compare/1.19.5...1.20.0
[1.19.5]: https://github.com/Faulo/slothsoft-farah/compare/1.19.4...1.19.5
[1.19.4]: https://github.com/Faulo/slothsoft-farah/compare/1.19.3...1.19.4
[1.19.3]: https://github.com/Faulo/slothsoft-farah/compare/1.19.2...1.19.3
[1.19.2]: https://github.com/Faulo/slothsoft-farah/compare/1.19.1...1.19.2
[1.19.1]: https://github.com/Faulo/slothsoft-farah/compare/1.19.0...1.19.1
[1.19.0]: https://github.com/Faulo/slothsoft-farah/compare/1.18.3...1.19.0
[1.18.3]: https://github.com/Faulo/slothsoft-farah/compare/1.18.2...1.18.3
[1.18.2]: https://github.com/Faulo/slothsoft-farah/compare/1.18.1...1.18.2
[1.18.1]: https://github.com/Faulo/slothsoft-farah/compare/1.18.0...1.18.1
[1.18.0]: https://github.com/Faulo/slothsoft-farah/compare/1.17.0...1.18.0
[1.17.0]: https://github.com/Faulo/slothsoft-farah/compare/1.16.13...1.17.0
[1.16.13]: https://github.com/Faulo/slothsoft-farah/compare/1.16.12...1.16.13
[1.16.12]: https://github.com/Faulo/slothsoft-farah/compare/1.16.11...1.16.12
[1.16.11]: https://github.com/Faulo/slothsoft-farah/compare/1.16.10...1.16.11
[1.16.10]: https://github.com/Faulo/slothsoft-farah/compare/1.16.9...1.16.10
[1.16.9]: https://github.com/Faulo/slothsoft-farah/compare/1.16.8...1.16.9
[1.16.8]: https://github.com/Faulo/slothsoft-farah/compare/1.16.7...1.16.8
[1.16.7]: https://github.com/Faulo/slothsoft-farah/compare/1.16.6...1.16.7
[1.16.6]: https://github.com/Faulo/slothsoft-farah/compare/1.16.5...1.16.6
[1.16.5]: https://github.com/Faulo/slothsoft-farah/compare/1.16.4...1.16.5
[1.16.4]: https://github.com/Faulo/slothsoft-farah/compare/1.16.3...1.16.4
[1.16.3]: https://github.com/Faulo/slothsoft-farah/compare/1.16.2...1.16.3
[1.16.2]: https://github.com/Faulo/slothsoft-farah/compare/1.16.1...1.16.2
[1.16.1]: https://github.com/Faulo/slothsoft-farah/compare/1.16.0...1.16.1
[1.16.0]: https://github.com/Faulo/slothsoft-farah/compare/1.15.1...1.16.0
[1.15.1]: https://github.com/Faulo/slothsoft-farah/compare/1.15.0...1.15.1
[1.15.0]: https://github.com/Faulo/slothsoft-farah/compare/1.14.4...1.15.0
[1.14.4]: https://github.com/Faulo/slothsoft-farah/compare/1.14.3...1.14.4
[1.14.3]: https://github.com/Faulo/slothsoft-farah/compare/1.14.2...1.14.3
[1.14.2]: https://github.com/Faulo/slothsoft-farah/compare/1.14.1...1.14.2
[1.14.1]: https://github.com/Faulo/slothsoft-farah/compare/1.14.0...1.14.1
[1.14.0]: https://github.com/Faulo/slothsoft-farah/compare/1.13.1...1.14.0
[1.13.1]: https://github.com/Faulo/slothsoft-farah/compare/1.13.0...1.13.1
[1.13.0]: https://github.com/Faulo/slothsoft-farah/compare/1.12.7...1.13.0
[1.12.7]: https://github.com/Faulo/slothsoft-farah/compare/1.12.6...1.12.7
[1.12.6]: https://github.com/Faulo/slothsoft-farah/compare/1.12.5...1.12.6
[1.12.5]: https://github.com/Faulo/slothsoft-farah/compare/1.12.4...1.12.5
[1.12.4]: https://github.com/Faulo/slothsoft-farah/compare/1.12.3...1.12.4
[1.12.3]: https://github.com/Faulo/slothsoft-farah/compare/1.12.2...1.12.3
[1.12.2]: https://github.com/Faulo/slothsoft-farah/compare/1.12.1...1.12.2
[1.12.1]: https://github.com/Faulo/slothsoft-farah/compare/1.12.0...1.12.1
[1.12.0]: https://github.com/Faulo/slothsoft-farah/compare/1.11.4...1.12.0
[1.11.4]: https://github.com/Faulo/slothsoft-farah/compare/1.11.3...1.11.4
[1.11.3]: https://github.com/Faulo/slothsoft-farah/compare/1.11.2...1.11.3
[1.11.2]: https://github.com/Faulo/slothsoft-farah/compare/1.11.1...1.11.2
[1.11.1]: https://github.com/Faulo/slothsoft-farah/compare/1.11.0...1.11.1
[1.11.0]: https://github.com/Faulo/slothsoft-farah/compare/1.10.0...1.11.0
[1.10.0]: https://github.com/Faulo/slothsoft-farah/compare/1.9.2...1.10.0
[1.9.2]: https://github.com/Faulo/slothsoft-farah/compare/1.9.1...1.9.2
[1.9.1]: https://github.com/Faulo/slothsoft-farah/compare/1.9.0...1.9.1
[1.9.0]: https://github.com/Faulo/slothsoft-farah/compare/1.8.0...1.9.0
[1.8.0]: https://github.com/Faulo/slothsoft-farah/compare/1.7.1...1.8.0
[1.7.1]: https://github.com/Faulo/slothsoft-farah/compare/1.7.0...1.7.1
[1.7.0]: https://github.com/Faulo/slothsoft-farah/compare/1.6.1...1.7.0
[1.6.1]: https://github.com/Faulo/slothsoft-farah/compare/1.6.0...1.6.1
[1.6.0]: https://github.com/Faulo/slothsoft-farah/compare/1.5.1...1.6.0
[1.5.3]: https://github.com/Faulo/slothsoft-farah/compare/1.5.2...1.5.3
[1.5.2]: https://github.com/Faulo/slothsoft-farah/compare/1.5.1...1.5.2
[1.5.1]: https://github.com/Faulo/slothsoft-farah/compare/1.5.0...1.5.1
[1.5.0]: https://github.com/Faulo/slothsoft-farah/compare/1.4.2...1.5.0
[1.4.2]: https://github.com/Faulo/slothsoft-farah/compare/1.4.1...1.4.2
[1.4.1]: https://github.com/Faulo/slothsoft-farah/compare/1.4.0...1.4.1
[1.4.0]: https://github.com/Faulo/slothsoft-farah/compare/1.3.1...1.4.0
[1.3.1]: https://github.com/Faulo/slothsoft-farah/compare/1.3.0...1.3.1
[1.3.0]: https://github.com/Faulo/slothsoft-farah/compare/1.2.1...1.3.0
[1.2.1]: https://github.com/Faulo/slothsoft-farah/compare/1.2.0...1.2.1
[1.2.0]: https://github.com/Faulo/slothsoft-farah/compare/1.1.3...1.2.0
[1.1.3]: https://github.com/Faulo/slothsoft-farah/compare/1.1.2...1.1.3
[1.1.2]: https://github.com/Faulo/slothsoft-farah/compare/1.1.1...1.1.2
[1.1.1]: https://github.com/Faulo/slothsoft-farah/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/Faulo/slothsoft-farah/compare/1.0.2...1.1.0
[1.0.2]: https://github.com/Faulo/slothsoft-farah/compare/1.0.1...1.0.2
[1.0.1]: https://github.com/Faulo/slothsoft-farah/compare/1.0.0...1.0.1
[1.0.0]: https://github.com/Faulo/slothsoft-farah/releases/tag/1.0.0
