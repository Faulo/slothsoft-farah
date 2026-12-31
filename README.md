# Slothsoft Farah

[![Packagist Version](https://img.shields.io/packagist/v/slothsoft/farah)](https://packagist.org/packages/slothsoft/farah)
[![PHP Version Support](https://img.shields.io/packagist/php-v/slothsoft/farah)](https://www.php.net/)
[![Documentation](https://img.shields.io/badge/docs-reference-blue.svg)](https://faulo.github.io/slothsoft-farah/)
[![Test Status](https://github.com/Faulo/slothsoft-farah/actions/workflows/ci-tests.yml/badge.svg)](https://github.com/Faulo/slothsoft-farah/actions/workflows/ci-tests.yml)
[![license badge](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

Files and Resources and Hypertext: a manifest-driven content management and asset delivery package for slothsoft modules.

Farah resolves `farah://vendor@module/path?arguments#stream` URLs through XML manifests, turns assets into executable results, and exposes those results as PSR-7 responses, DOM writers, file writers, stream writers, or chunk writers. It also ships the XML schemas, XSLT assets, JavaScript helpers, and small command-line tools used by existing Farah modules.

This is an older slothsoft package with active infrastructure and historical compatibility code. The package is kept installable for existing consumers, but not every namespace is recommended for new code.

## Upgrading from 1.x to 2.0

1. Use PHP 8.2 or newer and Core 1.17.4 or newer in the 1.x series. Upgrade native `ext-ds` to 2.x or disable it in both the CLI and web runtimes. Composer supplies the [DS 2 polyfill](#requirements).
2. Move site defaults, translation, HTTP cache policy and tracking into [module configuration](#module-configuration). Set the site's default module and sitemap explicitly. Register every module with settings before the first configuration read. **Keep credentials out of `config.yaml`** because `/current-config` exposes its contents.
3. Update [asset parameter filters and executable builders](#migrating-asset-parameters-to-farah-20) to bind typed arguments and accept the third builder argument. Keep the canonical URL arguments for links and cache keys.
4. Update [stream selection and references](#migrating-stream-selection-to-farah-20), replace mutable instruction collections and migrate uses of [internal classes](#php-api-migration-for-farah-20). Use a URL when setting [the current sitemap](#sitemap-configuration-and-runtime-data). Existing sitemap XML can retain its legacy schema.
5. Update development dependencies to Farah Testing 2.x and PHPUnit 10–13. Check manifest strategies and verify that default XML documents carry their canonical real URL.

## Compatibility Policy

Farah follows semantic versioning. Classes, interfaces, and traits marked `@internal` in their PHPDoc are implementation details and may change or disappear in any release. This applies to the whole type, including its public members. The generated API reference lists the supported PHP types. Their public signatures and protected extension points remain backward-compatible within a major version.

The same boundary applies to PHP class names in manifests. Use the documented strategy interfaces for custom behavior. Farah can change the internal classes selected by its default asset builder while preserving the manifest elements, attributes, and streams that applications use.

All code in this package must remain syntactically valid on the PHP version declared by `PHP_VERSION` in `.env` and behaviorally compatible with every PHP version covered by CI.

Bug fixes are allowed in every area of the package, including deprecated and historical APIs. Deprecated APIs should not be used for new code, but they are still expected to keep working for existing consumers, including compatibility fixes for newer PHP versions.

Adding dependencies is acceptable when the dependency is justified by the change and remains compatible with this package's supported PHP versions.

Farah 1.30 removes its historical work scheduler. [Cron tracks the replacement and downstream migration](https://github.com/Faulo/slothsoft-cron/issues/1). Applications using the historical classes should stay on an earlier Farah release until they can migrate to Cron's work API.

## Current / Supported Areas

These areas provide supported APIs for new or maintained Farah code. Individual types marked `@internal` are excluded.

- `Slothsoft\Farah\Kernel`
    - Request/response orchestration for Farah page and asset lookups.
    - Process-wide current request, page, sitemap, and tracking configuration.
- `Slothsoft\Farah\FarahUrl`
    - Immutable Farah URL value objects for authorities, paths, query arguments, and stream identifiers.
    - PSR-7 `UriInterface` integration for the `farah://vendor@module/path?arguments#stream` URL format.
- `Slothsoft\Farah\Module`
    - Module registration and resolution from manifest to asset, executable, result, and writer interfaces.
    - File-system cache/data path helpers scoped by Farah URL.
- `Slothsoft\Farah\Module\Manifest`
    - XML manifest loading and asset construction.
    - Strategy interfaces for tree loading and asset building.
- `Slothsoft\Farah\Module\Asset`
    - Asset lookup, path and reference resolution, manifest instructions, parameter filtering, parameter suppliers, and executable builders.
    - Manifest instructions for imports, links, templates, documents, manifests, scripts, stylesheets, and dictionaries.
- `Slothsoft\Farah\Module\Executable`
    - Executable lookup and result building.
    - Result builders for DOM writers, file writers, streams, chunk writers, maps, and CLI delegation.
- `Slothsoft\Farah\Module\Result`
    - Result lookup and conversion into DOM, file, stream, string, and chunk writer forms.
- `Slothsoft\Farah\RequestStrategy` and `Slothsoft\Farah\ResponseStrategy`
    - Page, asset, and route lookup strategies.
    - Header/body response sending strategies.
- `Slothsoft\Farah\Http`
    - Namespaced HTTP helpers for PSR-7 messages, status codes, content coding, and transfer coding.
- `Slothsoft\Farah\LinkDecorator`
    - HTML, SVG, and Farah link decoration for generated DOM output.
- `farah://` streams
    - Composer registers the stream wrapper automatically. Open resources by URL through PHP's stream functions.
- `Slothsoft\Farah\Schema`
    - Schema lookup for bundled Farah XML schemas.
- `Slothsoft\Farah\Exception`
    - Package-specific exception types and DOM-serializable exception context.
- `Slothsoft\Farah\Dictionary`
    - Dictionary loading and transformation helpers used by older XML/XSLT workflows.
- `Slothsoft\Farah\Sites`
    - Domain and sitemap lookup model for page routing.
- `Slothsoft\Farah\Configuration`
    - Module settings and constructor injection, plus configuration fields for Farah URLs and assets.
- `assets/`
    - Farah's own module manifest, XML schemas, XSLT templates, sitemap generator assets, and JavaScript helper assets.
- `scripts/farah-asset` and `scripts/farah-page`
    - Composer binaries for resolving a Farah asset URL or page URL from the command line.

## Module configuration

Place an optional `config.yaml` beside `manifest.xml`. Use the vendor and module names as the first two keys. A site can override a dependency by writing the same keys in its own file.

```yaml
example:
  gallery:
    itemsPerPage: 24
```

`Module::register()` loads settings in registration order. Later maps merge recursively, while scalars and lists replace earlier values. Use `[]` to clear a list. A dot separates path components. Register all modules with settings before the first configuration read, including reads during strategy construction. The first read freezes the merged settings for the process so shared strategies see consistent values.

Use `Module::getConfig('example.gallery.itemsPerPage')` for direct access. A missing path throws `OutOfBoundsException`. The default asset builder can supply scalar, array and backed enum constructor arguments to any of its six strategy types.

```php
use Slothsoft\Farah\Configuration\InjectConfig;

// Inside a strategy class
public function __construct(
    #[InjectConfig('example.gallery.itemsPerPage')] private int $itemsPerPage
) {
}
```

Classes constructed directly receive ordinary constructor arguments. Keep request data out of settings because strategies are shared across assets.

### Configuration in XSLT

**All settings in `config.yaml` are public.** The `farah://slothsoft@farah/current-config` asset exposes the entire merged configuration as XML, including site overrides. Keep passwords, tokens and other private data in the deployment environment or a separate secret store. Farah does not redact individual keys.

Include the configuration in a transformation with this manifest instruction.

```xml
<use-document name="config" ref="farah://slothsoft@farah/current-config" />
```

The document root is an unnamespaced `<config>`. Each child element's tag gives its type (`map`, `list`, `string`, `integer`, `float`, `boolean` or `null`). Children of a map carry their exact YAML key in `@name`, including MIME types and domain names. List members are unnamed and retain their order. Scalar values are text. Compare booleans to the string `'true'` in XPath 1.0.

```xml
<config>
    <map name="slothsoft">
        <map name="farah">
            <map name="translation">
                <list name="supportedLanguages">
                    <string>en-us</string>
                    <string>de-de</string>
                </list>
            </map>
        </map>
    </map>
</config>
```

Use `*` to select a setting by name independently of its type.

```xml
<xsl:variable name="config" select="/*/sfm:document-info[@name='config']/*" />
<xsl:variable name="farah" select="$config/*[@name='slothsoft']/*[@name='farah']" />
<xsl:variable name="languages" select="$farah/*[@name='translation']/*[@name='supportedLanguages']/*" />
```

Here `sfm` denotes `http://schema.slothsoft.net/farah/module`. The XML reflects the same settings as `Module::getConfig()`. Query parameters have no effect.

### Routing

Set the site defaults in its own `assets/config.yaml`. For example, a site registered as `example@blog` can use the following settings.

```yaml
slothsoft:
  farah:
    routing:
      defaultModuleAuthority: example@blog
      sitemap: 'farah://example@blog/sitemap'
      defaultPageStream: html
```

- `defaultModuleAuthority` defaults to `slothsoft@farah`. Set this to a registered authority for unqualified asset URLs when no sitemap is active. Reusable packages should leave this setting alone and use qualified URLs for cross-module references.
- `sitemap` defaults to `null`. Move the absolute Farah URL from the site's `Kernel::setCurrentSitemap()` call here. A runtime override takes precedence until cleared. An explicit `sitemap` argument on `/current-sitemap` still wins.
- `defaultPageStream` defaults to `null`, leaving each asset's default representation intact. Use `html` for HTML5 or `xml` for XML serialization of documents. A named stream such as `json` requires support from the target asset. An explicit stream on the page reference wins, followed by a stream supplied to the `LookupPageStrategy` constructor, then this setting. Remove the Docker `FARAH_PAGE_TYPE` override to let YAML select the stream. Direct asset requests are unaffected.

Remove the `makeDefault` argument from both registration methods and replace `Module::setDefaultModule()` with `routing.defaultModuleAuthority`. Complete registration before looking up the default authority or configured sitemap, since these operations read configuration.

### Public asset URLs

Pass a complete Farah URL to `Kernel::createPublicAssetUrl()` to link directly to an asset. The returned PSR-7 URI keeps the module, path and query arguments. Generating the link does not execute the target or follow a proxy.

```php
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Kernel;

$asset = FarahUrl::createFromReference('farah://example@blog/download?version=abc123');
$href = (string) $asset->toAssetHref(); // /example@blog/download?version=abc123
$url = (string) Kernel::createPublicAssetUrl($asset); // https://blog.example/example@blog/download?version=abc123
```

In this example the sitemap declares `<domain name="blog.example">` and the request uses HTTPS. `Kernel::getPublicOrigin()` returns `https://blog.example`. Only the HTTP or HTTPS scheme comes from the request. The host comes from the sitemap, with no port or user information. Without a web request the scheme defaults to HTTPS. Both Kernel methods require a configured sitemap with a domain name and throw `ConfigurationRequiredException` if it is missing.

`toAssetHref()` works without a sitemap and preserves fragments for use in document metadata. Browsers omit fragments from HTTP requests, so `createPublicAssetUrl()` throws `InvalidArgumentException` for a nonempty stream fragment. To link to a named stream, use a proxy that selects it by default, such as `farah://slothsoft@farah/current-sitemap/json`.

### HTTP cache policy

Farah sends `Cache-Control: must-revalidate, max-age=…` for asset responses. Set lifetimes in seconds. The longest matching MIME type prefix wins, including an explicit age of zero. Unmatched types use `defaultMaxAge` (zero by default). Farah sets 60 seconds for `image`, `text/css`, `application/font`, `application/javascript` and `application/xml`.

```yaml
slothsoft:
  farah:
    http:
      cache:
        defaultMaxAge: 0
        maxAgeByMimeType:
          image: 86400
          image/svg+xml: 3600
```

This example keeps Farah's other prefixes. Replace calls to `HTTPResponse::cacheDurations()` and the `cache-duration` entry in `HTTPResponse::setHttpConfig()` with these settings.

### Translation

Replace `Dictionary::setSupportedLanguages('en-us', 'de-de')` in the site bootstrap with the following in `assets/config.yaml`.

```yaml
slothsoft:
  farah:
    translation:
      supportedLanguages: [en-us, de-de]
      mode: both
```

The default language list is empty, which disables automatic translation. Farah checks the request's `lang` parameter, the language cookie and the `Accept-Language` header, then falls back to the first supported language. Set the current request before resolving assets. A language change clears cached assets. A writer already obtained retains its language.

For sites with two or more supported languages, `/sitemap-generator` emits an `x-default` alternate and a `?lang=…` alternate for each language in configuration order. The generator ignores the legacy `sfd:languages` sitemap attribute.

| Mode | Template output |
|---|---|
| `linked` (default) | Resolve `sfd:dict` and `sfd:lookup` against the ordered `<link-dictionary>` URLs, including inherited links. No local `/dictionary` is required. |
| `legacy` | Translate `data-dict` markup using the module's `/dictionary/<language>` XHTML dictionary. |
| `both` | Apply the legacy pass first, then the linked pass. Use this while migrating mixed pages. |

During XSLT, `sfd:lookup-text()` sees the dictionaries linked to this transformation. Nested transformations restore the enclosing scope when they finish. Dictionary links no longer register global lookup sources.

Custom builders that previously called `Dictionary::setLang()` and constructed `TranslationDOMWriter2` can select an explicit language for a single writer. Supply the transformation writer, its Farah URL and its `LinkInstructionCollection`.

```php
use Slothsoft\Farah\Translation\ETranslationMode;
use Slothsoft\Farah\Translation\Translator;

$translator = new Translator(ETranslationMode::Linked, 'de-de');
$writer = $translator->translate($writer, $contextUrl, $links);
```

### Tracking

Remove calls to `Kernel::setTrackingEnabled()` and `Kernel::setTrackingExceptionUris()`. Tracking defaults to disabled. To enable it with exclusions, add this section to the site's `assets/config.yaml`.

```yaml
slothsoft:
  farah:
    tracking:
      enabled: true
      exceptionUris:
        - /health
        - /preview?draft=1
        - https://example.test/private
```

`Kernel::shouldTrack($request)` checks for exact matches against the URI path, request target or absolute URI. A path excludes all its query variants, while a request target can exclude one specific query. Subpaths require their own entries.

## HTTP Content Type

Farah's request strategies set `X-Content-Type-Options: nosniff` on responses with a `Content-Type` header. This lets browsers use the declared type and display short plain-text chunks as they arrive.

Request strategies send `X-Accel-Buffering: yes` for bufferable results and `no` for non-bufferable results. Farah's body sender uses `no` to flush each chunk. When creating a response directly with `MessageFactory::createServerResponse()`, pass the header explicitly to request flushing.

## HTTP Byte Ranges

Request strategies support single bounded, open-ended, and suffix byte ranges on GET requests. Local files and virtual streams use native integer sizes and offsets. An uncompressed stream whose PSR-7 size is unknown can supply a nonnegative integer `size` in its result file statistics. For compressed content, the size describes the compressed representation.

Ranges are read lazily with bounded reads. Seekable sources use native absolute, end-relative, or relative seeks. Non-seekable sources discard preceding bytes incrementally. Reading a range never caches the entire source. Unknown-size bufferable representations retain the existing caching fallback to discover their length.

Unsatisfiable single ranges return 416 with `Content-Range: bytes */size`. Range header values can exceed `PHP_INT_MAX` and are checked against the representation size before conversion. Malformed or unsupported ranges, valid multiple ranges, ranges on empty or unknown-size representations, and ranges on other methods are ignored. Conditional requests take precedence over ranges, and `If-Range` must match the selected representation. The internal range stream is forward-only and read-only.

## Forcing an HTTP Response During Asset Resolution

The `Slothsoft\Farah\Exception\HttpDownload*` exceptions intentionally interrupt normal rendering. They let an asset embedded in a page select the complete HTTP response, for example when an archive listing serves a file instead of rendering its surrounding page.

Choose the exception according to the payload already available:

| Exception                         | Payload                | Handling                                                                                                                                                   |
|-----------------------------------|------------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `HttpDownloadAssetException`      | `ExecutableStrategies` | `Asset` builds the default result. When thrown from a result builder, `Executable` invokes the supplied replacement result builder for the current stream. |
| `HttpDownloadExecutableException` | `ResultStrategies`     | `Executable` creates a result for the current stream. Its historical `getExecutable()` accessor returns these result strategies.                           |
| `HttpDownloadException`           | `ResultInterface`      | The request strategy sends the supplied result directly.                                                                                                   |

For example, an `ExecutableBuilderStrategyInterface` implementation can select a local file like this:

```php
$builder = new FileInfoResultBuilder($file);
throw new HttpDownloadAssetException(new ExecutableStrategies($builder));
```

Throw strategy-carrying exceptions from builder hooks: `HttpDownloadAssetException` is handled during executable or result building, and `HttpDownloadExecutableException` during result building. `HttpDownloadException` must reach the request strategy while it is resolving the result or preparing its stream; it cannot replace a response after body transmission has started.

All three constructors default to a forced attachment response. Pass `true` as the second argument to display the selected result inline. Both modes bypass the enclosing page transformation and retain the selected result's filename, media type, and content. These signals represent successful response selection; unrelated exceptions continue to propagate as failures.

The executable examples live in `tests/RequestStrategy/DownloadArchiveBuilder.php` and `tests/API/RequestStrategy/HttpDownloadResponseTest.php`, using the local manifest, layout, and binary payload under `test-files/http-downloads/`. They cover ordinary listing rendering, attachment and inline responses, result-builder variants, direct results, and HEAD requests.

`DownloadArchiveParameterFilter` binds sanitized `stage` and `action` strings to a readonly `DownloadArchiveArguments` DTO. The executable builder passes that DTO to a fresh result-builder instance for each executable, so later result building reads the same typed values without sharing request state or reparsing canonical URL arguments.

## Historical / Deprecated

These components are included for historical reasons only. Do not use them for new code.

- `Slothsoft\Farah\Cache`
    - Small cache helpers retained for existing module behavior.
- `Slothsoft\Farah\Container`
    - Minimal container interface used by existing code.
- `Slothsoft\Farah\Daemon`
    - Socket-based daemon server/client helpers for long-running executable builders.
- `Slothsoft\Farah\Security`
    - Banned-user/session helper retained for existing deployments.
- `Slothsoft\Farah\Session`
    - Legacy session persistence helper.
- `Slothsoft\Farah\Tracking`
    - Request tracking, log table, archive, tick, and view helpers.
- `Slothsoft\Farah\HTTPClosure`, `HTTPCommand`, `HTTPEvent`, `HTTPRequest`, and `HTTPResponse`
    - Legacy root-level HTTP classes predating the current PSR-7 request/response flow.
    - Prefer `Slothsoft\Farah\Http`, `Slothsoft\Farah\RequestStrategy`, `Slothsoft\Farah\ResponseStrategy`, and PSR-7 message interfaces for new code.
- The `/sites` asset in `assets/manifest.xml`
    - Deprecated alias for `/current-sitemap`.

## Farah Modules

A Farah module is registered with a vendor/module authority and an asset directory:

```php
use Slothsoft\Farah\Module\Module;

Module::registerWithXmlManifestAndDefaultAssets(
    'slothsoft@farah',
    __DIR__ . '/assets'
);
```

Registration order no longer selects a default module. `Module::getDefaultModule()` returns the [configured fallback authority](#routing) and throws `ModuleNotFoundException` if it is unregistered. `Module::getBaseUrl()` uses the active sitemap's authority whenever a sitemap is available.

The module manifest describes resources, directories, fragments, custom assets, imports, links, templates, parameter filters, and executable builders. Farah then resolves URLs through the pipeline:

```text
FarahUrl -> Manifest -> Asset -> Executable -> Result -> Writer/Response
```

Page routing can select HTML5 as the default representation without changing direct or internal asset lookups:

```php
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\RequestStrategy\LookupPageStrategy;

$requestStrategy = new LookupPageStrategy(null, FarahUrlStreamIdentifier::createHtml());
```

References with an explicit stream identifier keep that representation. Omitting the second constructor argument uses `routing.defaultPageStream`.

Example URLs:

```text
farah://slothsoft@farah/schema/module/1.1#file
farah://slothsoft@farah/current-sitemap#xml
farah://slothsoft@farah/sitemap-generator#html
```

See `assets/manifest.xml`, `assets/example-domain.xml`, and `test-files/` for canonical examples of manifests, domains, dictionaries, transformations, and path resolution behavior.

### State and object lifetimes

URLs, bound argument objects, strategy bundles and completed instruction collections are readonly. Custom argument objects should follow the same rule. A readonly reference can still point to a mutable DOM, stream or cache.

Keep shared strategies stateless. Resolve contextual defaults during parameter sanitation and pass the resulting values into an executable's builders. Each runtime object owns its lazy caches. A manifest caches assets, an asset caches executables, an executable caches instructions and results, and a result caches writers and metadata. Use `Module::clearAllCachedAssets()` to discard cached asset lookups. The module registrations and URL pool remain available.

### PHP API migration for Farah 2.0

Build instructions from complete inputs. The executable and its aliases share the resulting readonly collections. Their public lists preserve first occurrence order and remove duplicates. The contained writers can still cache output.

- Pass writers and the optional template to `new UseInstructionCollection($rootUrl, $writers, $templateUrl)`. Replace `addManifestData()` and `addDocumentData()` with entries in the writer list. Use `AssetDocumentDOMWriter` for documents. For manifest metadata, use `UseInstructionCollection::createManifestWriter($url, $name)`.
- Supply link URLs through named arguments such as `new LinkInstructionCollection(scriptUrls: [$script])`. Replace set mutation with `$links = $links->withStylesheets(...$urls)` or `$links = $links->mergeWith($other)`. Both inputs remain unchanged. Test an empty list with `$links->dictionaryUrls === []`.
- Pass children to `new AssetFragmentDOMWriter($url, $writers)` in place of calling `appendChild()`. When a manifest embeds a document, its parent emits inherited links once. Resolving the same document independently still includes its own links.

Replace `$builder->addStreamBuilder($type, $stream)` with a complete map at construction, such as `new MapResultBuilder($default, ['json' => $stream])`. Keys are fragment names without the leading `#`. Unrecognized fragments still select the default stream.

Use `Slothsoft\Farah\Module\Manifest\ManifestVocabulary` for manifest names and values. For example, custom path resolvers can build elements with `ManifestVocabulary::TAG_CUSTOM_ASSET`, `ManifestVocabulary::ATTR_NAME`, and `ManifestVocabulary::ATTR_EXECUTABLE_BUILDER`. The runtime `Manifest` class is internal.

The module 1.1 schema no longer accepts `<closure>`. Use `<custom-asset executable-builder="…" />` for executable PHP logic. Legacy `<external-resource>`, `<source>`, and `<options>` elements retain their metadata. The default builder does not fetch remote content or apply conversion options.

Select streams through `FarahUrlStreamIdentifier`. Each factory returns the same pooled identifier as `createFromString()` with the corresponding fragment.

| Former selector                 | Public factory                            | Fragment |
|---------------------------------|-------------------------------------------|----------|
| `Executable::resultIsDefault()` | `FarahUrlStreamIdentifier::createEmpty()` | `''`     |
| `Executable::resultIsXml()`     | `FarahUrlStreamIdentifier::createXml()`   | `'xml'`  |
| `Executable::resultIsHtml()`    | `FarahUrlStreamIdentifier::createHtml()`  | `'html'` |

### Sitemap configuration and runtime data

`Kernel::setCurrentSitemap()` accepts a `FarahUrl`, a Farah URL string, or null. `getCurrentSitemap()` returns the configured `FarahUrl`, retaining its query arguments and selected stream without resolving an asset. `hasCurrentSitemap()` checks both the runtime override and site configuration. Passing null or calling `clearCurrentSitemap()` restores the configured sitemap. Load the configuration with `Module::resolveToDOMWriter(Kernel::getCurrentSitemap())->toDocument()`. Consumers of the former asset return type should replace `getCurrentSitemap()->createUrl()` with `getCurrentSitemap()`, and use Module's resolution APIs when an asset or executable is needed.

Site configuration uses `http://schema.slothsoft.net/farah/sitemap` (`sfs`). Version `2.0` is an input contract: it allows includes and optional titles, and excludes the generated `uri`, `url`, and `current` attributes. Its schema is available at `farah://slothsoft@farah/schema/sitemap/2.0`.

`SitemapBuilder` is a stateless strategy that creates a `SitemapWriter` per executable. XML and JSON representations share that writer, which owns the canonical URL and caches its first successfully derived document. The writer delegates document derivation to `SitemapNormalizer`. For configuration with `version="2.0"`, `/current-sitemap` produces `http://schema.slothsoft.net/farah/runtime-sitemap` (`sfr`), version `1.0`. The runtime schema requires titles and routing URLs and disallows includes and arbitrary foreign metadata. The normalizer preserves references, redirects, explicit external paths, status flags, module parameters, and `xml:lang`. Its schema is available at `farah://slothsoft@farah/schema/runtime-sitemap/1.0`.

```xml
<domain xmlns="http://schema.slothsoft.net/farah/sitemap"
        xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:schemaLocation="http://schema.slothsoft.net/farah/sitemap https://schema.slothsoft.net/farah/sitemap/2.0.xsd"
        name="example.test" vendor="example" module="site" version="2.0">
    <page name="about" ref="/pages/about" />
</domain>
```

Unversioned, `1.0`, and `1.1` configurations retain the legacy output namespace and version. Existing schema files and site configurations remain supported. All normalization creates a separate derived document, leaving the configured source and included assets unchanged. The fallback localhost sitemap retains version `1.1`.

`SitemapNormalizer` dispatches explicit configuration version `2.0` to `RuntimeSitemapNormalizer` and all other inputs to `LegacySitemapNormalizer`. The legacy class owns the existing clone, include expansion, and DOM annotation behavior. The two classes have independent implementations and tests, including their own include expansion, so runtime optimizations can evolve without altering the legacy algorithm.

`RuntimeSitemapNormalizer` emits a fixed vocabulary: unprefixed `domain`, `page`, and `file` elements in the runtime namespace, and `sfm:param` elements in the module namespace. The root declares only the default runtime namespace and `xmlns:sfm="http://schema.slothsoft.net/farah/module"`. Runtime elements retain the schema's known unqualified attributes and `xml:lang`; parameters retain attributes defined for module 1.1 parameters. Unknown elements and their subtrees, unknown attributes, other namespaced metadata (including `sfd:languages` and `xsi:schemaLocation`), and non-element content are discarded. No arbitrary prefix mappings are copied. Consumers can locate the schema from the root namespace and version.

The normalizer reads source elements in one traversal, emits escaped XML with derived attributes, and parses the completed result once. It clones the source only when includes require expansion. This avoids constructing and annotating an intermediate DOM and then copying each node into the runtime namespace. Accepted attribute values and include lookup inheritance are preserved; exact source serialization is not an output contract. Legacy normalization retains its metadata and document preservation behavior.

`/current-sitemap` accepts `sitemap` (a Farah URL, including its query and selected stream) and `scheme` (`http` or `https`, case-insensitive). The sitemap defaults to `Kernel::getCurrentSitemap()`; when no sitemap is configured, normalization produces the legacy localhost fallback. The scheme defaults to the current request's supported web scheme, or `https` when no supported request scheme is configured. Relative sitemap references use the module base URL. Missing, empty, or invalid values select their contextual defaults. Unrelated query arguments are discarded.

`SitemapNormalizationParameterFilter` resolves these defaults during sanitation, and binds them to readonly `SitemapArguments`. Both resolved inputs appear in the executable's canonical query, so implicit defaults and equivalent explicit inputs share the same executable and document. `SitemapBuilder` passes the DTO to its writer; the writer does not read Kernel. For example, `/current-sitemap?sitemap=farah%3A%2F%2Fexample%40site%2Fsitemap&scheme=https` normalizes that configuration independently of Kernel's selected sitemap and request scheme. The derived document's `documentURI` is the canonical URL including these arguments. XML proxies share that document; JSON representations share the canonical JSON result.

`Domain::getXPath()` registers `sfr` alongside `sfs`, and the bundled sitemap generator handles both legacy and runtime output. Other consumers should bind the namespace for their selected configuration version; with a standalone `DOMXPath`, register `sfr` explicitly using `Domain::NS_RUNTIME`.

### Resolving Farah URL references

Use `FarahUrl::getQueryArguments()` to read the parsed `FarahUrlArguments` object; `getQuery()` returns its query string. The former `getArguments()` accessor remains available as a deprecated alias.

A proxy's default result uses the stream selected by its manifest reference. For example, `/current-sitemap/json` selects `/current-sitemap#json`, returns JSON, and retains `#json` in `createRealUrl()`. An explicit stream on the proxy overrides that selection. The proxy has its own result and shares the target's writers. The `#xsl-template` stream of a transformation similarly proxies the template's XML result. Stream identifiers come from the object pool and are compared by identity; pass URL strings across process boundaries rather than serializing pooled URL objects.

Farah normalizes stream identifiers before looking up a cached result. Equivalent selectors on one executable share the same result and writers. For example, `/xsl/html?includes=embed` and `/xsl/html?includes=embed#xml` return the same DOM document. Its `documentURI` is `farah://slothsoft@farah/xsl/html?includes=embed`. A default XML document must carry its canonical real URL, including sanitized arguments. Named representations such as `#xsl-source` have no such requirement. A supplied DOM writer retains the URI chosen by its producer.

On a result, `createUrl()` identifies the canonical local selection and `createRealUrl()` follows the selected target. Both `/current-sitemap/json` and `/current-sitemap/json#json` select the proxy's default. The local URL for `/current-sitemap/json#xml` must retain `#xml` because dropping it would select JSON. The real URL identifies the XML default of `/current-sitemap` with its normalized arguments.

Farah normalizes `/a` and `/a/` to the same asset path, `/a`. A relative child path appends to the entire base path, so `child` resolves to `/a/child` from either form. RFC 3986 merges relative paths with the base path up to its last slash. [RFC 3986 path merging](https://www.rfc-editor.org/rfc/rfc3986.html#section-5.2.3)

An empty or fragment-only reference keeps the base path and query arguments. A query-only reference keeps the base path and replaces the query, so `?` clears it. A reference with a scheme, authority, or non-empty path uses its own query. The stream identifier always comes from the reference.

### Configuring asset references

`AssetInterface::resolveReference($args, $fragment)` returns the immediate target URL or `null` for local content. `createRealUrl()` follows the chain to the canonical target. A manifest `ref` supplies the default stream and takes precedence over caller arguments with the same names. An explicit selector overrides the stream at the first hop. For example, a reference to `/example-page#xsl-template` exposes the stylesheet by default and the rendered page for `#html`.

The default resolver for transformations exposes `#xsl-template` only when the use instructions select a template. Both `<use-template ref="..." />` and `use="template"` on a local resource select the template's XML representation. Other assets without a `ref` use local streams by default.

Set `reference-resolver` on a manifest node to replace its default resolver. For example, a custom resolver can expose a preview alongside locally generated content.

```xml
<fragment name="article" reference-resolver="Example\ArticleReferenceResolver" />
```

Implement `Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy\ReferenceResolverStrategyInterface`. The resolver receives the asset, query arguments and a nullable stream identifier. Return a Farah URL for the selected target, or `null` to let the local builder handle the stream. A null selector requests the configured default. Each `DefaultAssetBuilder` shares strategy instances across its assets. Separate module registrations using the default builder have separate instances. Keep them stateless and avoid resolving the same selection recursively.

### Migrating stream selection to Farah 2.0

Replace `ResultBuilderStrategyInterface::isDifferentFromDefault()` with `normalizeStreamIdentifier()`. Return the empty identifier for requests equivalent to the default. Return the canonical named identifier for a distinct representation. For example, a builder with an optional JSON representation can use the following method.

```php
public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
    return (string) $requested === 'json' ? $requested : FarahUrlStreamIdentifier::createEmpty();
}
```

Normalization must be idempotent and must work before the result is built. Farah checks for references before calling the local result builder and caches results by their canonical local selector. Each referenced result retains its local URL and shares the target's writers, metadata and real URL. A default reference also inherits the target executable's use and link instructions. A reference for a single named stream leaves the asset's own instructions intact.

Farah 2.0 removes `FromReferenceExecutableBuilder`, `ProxyInstructionBuilder`, `ProxyResultBuilder` and `ProxyStreamBuilder`. Manifest reference elements such as `<use-document ref="..." />` work without an explicit builder. Remove explicit registrations of the retired builders. Use `reference-resolver` for custom forwarding rules and keep the executable builder responsible for local representations.

Custom assets must implement `AssetInterface::resolveReference(FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): ?FarahUrl`. Assets producing only local content can return `null`. When constructing `AssetStrategies` directly, pass a sixth argument implementing `ReferenceResolverStrategyInterface`. Use `NullReferenceResolver` for local content, `FromManifestReferenceResolver` for a manifest `ref`, or `TransformationReferenceResolver` for a transformation exposing `#xsl-template`.

### Migrating asset parameters to Farah 2.0

Update every `ExecutableBuilderStrategyInterface` implementation and direct caller to use the three-argument signature.

```php
public function buildExecutableStrategies(
    AssetInterface $context,
    FarahUrlArguments $args,
    AssetArgumentsInterface $typedArgs
): ExecutableStrategies;
```

Register builders and filters through the manifest's `executable-builder` and `parameter-filter` attributes. Implement `bindArguments(array $sanitized): AssetArgumentsInterface` on custom filters to map accepted names to a DTO. A filter may declare its concrete DTO return type, and the builder may narrow to that type with an `instanceof` assertion. `AbstractMapParameterFilter` and `AllowAllParameterFilter` provide the read-only `AssetArguments` map as a default. Its `has()` and `get()` methods support dynamic names and preserve explicitly bound null values.

The bundled font-face generator demonstrates a custom DTO in `src/Internal/FontFaceArguments.php`, `FontFaceParameterFilter.php`, and `FontFaceBuilder.php`. Its filter uses `NullableFarahUrlSanitizer` with the generator URL as the base, then binds the sanitized URL to a readonly `FontFaceArguments` object. The builder asserts that DTO type and reads its `?FarahUrl $assets` property directly. URL parsing happens before cache lookup, so equivalent references share the canonical URL and executable. Missing or invalid references bind to null and produce no result; an empty reference resolves to the generator URL, following the sanitizer's reference rules.

Explicit arguments passed to `AssetInterface::lookupExecutable()` take priority over manifest-supplied parameters. Manifest values fill missing keys before sanitization; an explicitly supplied empty value still overrides the manifest value.

Read native values from `$typedArgs`. For example, Unity's `MethodExecutable` needs the typed `quit` integer or an explicit cast from the canonical query string. Amber, Chat, and SSE already cast the checked integer parameters and still need the third builder argument.

Use `$args` for canonical URLs. `FarahUrlArguments::get()` returns a normalized string or array for a present key and the supplied fallback for an absent key. Normalization converts explicit null values to empty strings, omits empty arrays recursively, sorts keys, and preserves sparse indices. `createFromQuery()` and `createFromValueList()` both follow PHP's query parameter naming rules and parsing limits. Replace the former `set()` and `delete()` calls with the objects returned by `withArgument()` and `withoutArgument()`. `createFromValueList()` and `withArgument()` also accept `Stringable` objects and backed enums, including nested array entries. `FarahUrlArguments` owns their serialization and uses PHP's runtime `precision` setting for floats. Both `?key` and `?key=` supply an empty string and serialize as `?key`. Asset DTOs retain null values and sanitized array defaults, including nested empty arrays. Empty arrays are omitted from canonical queries; null values encode as empty
strings. Each asset reuses an executable when the accepted parameters produce the same canonical query.

Choose a sanitizer based on the type the builder needs.

Sanitizers define executable cache identity before the builder runs. Their results may contain scalars, `Stringable` objects, backed enum cases, and recursively sanitized arrays. Farah encodes scalars and `Stringable` objects as query strings and enum cases through their backing values; unsupported objects and resources throw `UnexpectedValueException`. Null values encode as empty strings; empty arrays are omitted from the query. Floats use PHP's runtime `precision` setting; values with the same query encoding share an executable. Configure precision before resolving assets. Sanitizers must accept the canonical query encoding of their non-null scalar and object results. They own the interpretation of empty query values. Missing parameters are passed to `apply()` as null. Resolve contextual defaults, such as a connection's IP address, there so that the resolved value participates in the cache key. `bindArguments()` only packages the normalized native values into a DTO; it must not apply
further normalization or resolve additional defaults. Binding and executable building happen only on cache misses.

- `Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer\EnumSanitizer` accepts a default string-backed enum case, such as `new EnumSanitizer(SearchMode::Names)`. The DTO receives the case and the URL receives its backing string.
- `EnumListSanitizer` resolves array entries or whitespace-separated tokens to backed enum cases in input order. Use `new EnumListSanitizer(SearchMode::class)` for every case or `allowedCases: [SearchMode::Printings]` for a subset. Unknown tokens are discarded and the default is an empty list. The DTO receives enum cases and the canonical URL stores their backing values as strings.
- Core 1.17.1's `ArraySanitizer(fields: [...])` applies every declared child sanitizer, passing missing fields through `apply(null)` recursively. Empty and invalid arrays reconstruct the declared defaults; unknown fields are discarded. Array defaults remain memoized, so contextual child defaults reached through `getDefault()` are resolved on first use.
- `NullableFarahUrlSanitizer` accepts an optional default as a `FarahUrl` or reference string and an optional `FarahUrl` base. When the base is omitted, references resolve against `Module::getBaseUrl()` at use time. Missing values, arrays, objects without `__toString()`, and rejected references use the resolved default. Relative defaults follow the current base on each call. Pass an explicit base to keep the resolution fixed. Use `new NullableFarahUrlSanitizer()` for a `null` fallback. An empty string follows the normal reference resolution rules and resolves to the base URL.

## Command-Line Usage

Initialize the testing submodule and install dependencies when working from a Farah checkout.

```bash
git submodule update --init --recursive
composer install
```

With DDEV, run `ddev composer install` after initializing the submodule. Composer uses the pinned checkout for Farah's own tests.

For asset paths, `farah-asset` uses Composer's root package as the module. For example, in `slothsoft/amber`, `/my-asset` resolves to `farah://slothsoft@amber/my-asset`. If the root package has no matching registered module, the CLI uses the normal sitemap or fallback authority. Qualified URLs always select their own module. This shorthand affects only the CLI argument.

```bash
composer exec farah-asset "/my-asset"
```

Retrieve a specific module's asset by Farah URL:

```bash
composer exec farah-asset "farah://vendor@module/path/to/asset?arguments#stream-type"
```

Retrieve a page by URL path:

```bash
composer exec farah-page "/path/to/page?arguments#stream-type"
```

## Development Notes

Mark new implementation types `@internal` by default. Expose a type deliberately when consumers need to construct, implement, extend, or receive it. Keep internal types out of public and protected signatures. `tests/API/PublicApiTest.php` checks the native type declarations.

Each source class, interface, and trait has one mirrored unit-test file: `src/Kernel.php` maps to `tests/KernelTest.php`. Keep related unit tests in that file and put `testClassExists`, `testInterfaceExists`, or `testTraitExists` first among its tests. A stub containing only that existence test must carry `@todo auto-generated` in its class PHPDoc; remove the marker when adding behavioral tests. Integration tests belong in `tests/API`, which is exempt from the mirror and stub rules.

Every non-generated test class must have a class PHPDoc naming the test class and linking its subject with `@see`, for example `KernelTest` and `@see Kernel`. API tests should reference each subject they exercise together; JavaScript and XSL tests can link their public `farah://` asset URLs.

Test classes must be `final` and marked `@internal` in their class PHPDoc, including generated stubs and API tests. Mark every test method with `#[Test]`; lifecycle hooks, data providers, and helper methods do not receive that attribute.

Some APIs use global or static process state, especially `Kernel`, `Module`, configuration fields, stream wrappers, session/tracking helpers, and request/page/sitemap state. Tests that exercise stateful behavior should isolate side effects with PHPUnit's `#[RunInSeparateProcess]` attribute. Test configuration uses attributes, and data providers must be static.

Tests may create temporary files through `temp_file`, `temp_dir`, or `Slothsoft\Core\IO\FileInfoFactory::createTempFile`; those helpers do not require manual cleanup. Files in `test-files/` are canonical fixtures.

The local development environment should provide the Composer development extensions. If an optional extension or platform feature is unavailable, affected tests may be skipped or impossible to run locally. Skipped tests should be treated as intentionally skipped unless the task is specifically about test skipping.

Use `.editorconfig` for coding style. Additional formatter or static-analysis tooling may be added later, but none is required right now.

Run tests with:

```bash
vendor/bin/phpunit
```

The full suite can take up to 600 seconds. Some API tests use browser mocking to validate the bundled JavaScript assets, including the first-run browser driver detection/download step.

Generate the public API reference with the same phpDocumentor image as GitHub Pages:

```bash
docker --context default run --rm --volume "$(pwd):/data" phpdoc/phpdoc:3 --target docs --template default
```

## Installation

```bash
composer require slothsoft/farah
```

## Requirements

Farah 2.0 uses DS 2.x. Composer installs `php-ds/php-ds` as a polyfill. If you have the native `ext-ds` extension enabled, upgrade it to 2.x or disable it before updating dependencies. Check both the CLI and web runtimes.

Farah URLs, authorities, paths, query arguments and stream identifiers implement `Ds\Key`. Replace `Ds\Hashable` type checks with `Ds\Key` when migrating. Maps and sets still compare these objects by value.

See `composer.json` for required PHP extensions and optional development extensions.
