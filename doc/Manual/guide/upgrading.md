# Upgrading

This page lists the changes which may need changes in your code. All changes are listed in the
[changelog](../changelog.md).

## From 1.1 to 1.2

Version 1.2 requires **PHP 8.5** with the extension `mbstring` and uses its new language features. Most changes are invisible
when you only call the library. You need to check your code mainly if you

- **extend classes** of the library (constructors, constants, properties),
- **write public properties** of library objects directly,
- rely on one of the **changes of behaviour** listed below.

**How to find affected code:** run your application and its tests on PHP 8.5 with
`error_reporting( E_ALL )`. Classes with incompatible subclasses fail to load with a fatal error,
forbidden property writes throw an `Error`, ignored results raise a warning (see below).

### Extending classes

| Change | Affects you if | What to do |
|--------|----------------|------------|
| Many constructors use **constructor property promotion**. Promoted properties have no default value anymore, they are set by the constructor only. | Your subclass overrides `__construct()` without calling `parent::__construct()`. Reading such a property then throws an `Error` (*must not be accessed before initialization*). | Call `parent::__construct( … )` in your constructor. |
| All **class constants are typed** (`int`, `string` or `array`), e.g. `public const int TYPE_FILE = 2;`. | Your subclass redeclares a constant of the library. | Declare a compatible type: `public const int TYPE_FILE = 2;` instead of `public const TYPE_FILE = 2;`. |
| Some properties with validation became **public properties with property hooks** (see [next section](#writing-properties)). | Your subclass redeclares one of them, e.g. `protected string $delimiter`. | Remove the redeclaration or declare it `public`. Within the class hierarchy, assignments run through the hook, so invalid values throw like the setters do. Hooked properties can not be passed by reference or unset. |
| Overriding methods and properties carry `#[\Override]`. | – | Nothing; recommended for your own subclasses as well. |
| `FS\File\CSS\Relocator::$className` is **removed**. It had no effect anymore; callbacks call `rewriteRelative()`, `removeDots()` and `_realpath()` via `static::`. | Your subclass sets `$className` (e.g. `protected static string $className = MyRelocator::class;`). | Remove the declaration. Overridden methods are used automatically. |

```php
class MyReader extends \CeusMedia\Common\FS\File\Block\Reader
{
	public function __construct( string $fileName, protected bool $strict = TRUE )
	{
		parent::__construct( $fileName );		//  required: sets $this->fileName
	}
}
```

### Writing properties

**Read-only from outside:** these public properties hold results or internal state and can now
only be written by the class itself and its subclasses (`public protected(set)`). Reading them works
as before; writing them from outside throws an `Error`.

| Class | Properties |
|-------|------------|
| `Alg\HtmlParser` | `errors` |
| `CLI\Downloader` | `redirected` |
| `FS\File\CSS\Combiner`, `FS\File\CSS\Compressor` | `statistics` |
| `FS\File\PHP\Lister` | `skippedFiles`, `skippedFolders` |
| `FS\Folder\MethodVisibilityCheck` | `count`, `found`, `list` |
| `Net\HTTP\Request`, `Net\HTTP\Response` | `headers` (the header object itself can still be changed) |
| `XML\Atom\Parser` | `channelData`, `entries`, `language` |
| `XML\DOM\XPathQuery` | `document`, `xPath` |

**Public and validated:** these properties were protected and are public now. Assignments are
validated or normalized like their setters, which remain available:

| Class | Properties | On assignment |
|-------|------------|---------------|
| `FS\File\Lock` | `timeout`, `sleep`, `expiration` | absolute value |
| `FS\File\CSV\Iterator` | `delimiter`, `enclosure` | must not be empty |
| `FS\AbstractNode` (`FS\File`, `FS\Folder`, …) | `pathName` | trailing slash removed |
| `Net\Reader` | `url` | must not be empty |
| `Net\HTTP\Header\Field` | `name` | must not be empty, lowercased |
| `Net\HTTP\Response` | `status` | status code is extended by its message, e.g. `404` → `404 Not Found` |
| `Net\HTTP\Response` | `body` | updates header `Content-Length` |
| `UI\Image` | `quality` | limited to 0–100 |
| `UI\Image` | `type` | must be GIF, JPEG or PNG, file extension is adjusted |
| `UI\Image\Graphviz\Graph` | `type`, `id` | must be `graph` or `digraph`; sanitized |
| `CLI\Command\BackgroundProcess` | `command` | must not be empty, not while running |

```php
$response->status = 404;		//  same as $response->setStatus( 404 )
echo $response->status;			//  "404 Not Found"
```

**Validated settings:** `Alg\Randomizer::$strength` must be between -100 and 100 and
`Alg\Randomizer::$maxTurns` at least 1, otherwise an `InvalidArgumentException` is thrown – also by
`configure()`. `UI\Image\Captcha::$quality` is limited to 0–100.

### HTML parsing

`Alg\HtmlParser` and `Net\Site\Crawler` parse HTML like browsers do, using the HTML5 parser of
PHP (`Dom\HTMLDocument`) instead of the HTML 4 parser of libxml (`DOMDocument::loadHTML()`).
HTML without a character set in a meta tag is read as UTF-8 – the old parser read it as
ISO-8859-1, which turned `Über` into `Ãber`. Content of `<template>` elements is not part of the
document anymore.

`Alg\HtmlParser` returns objects of the new DOM API. If you only use the methods returning
strings (`getTitle()`, `getDescription()`, `getMetaTags()`, …), nothing changes.

| Before | Now | What to do |
|--------|-----|------------|
| `getDocument()` returns `DOMDocument` | returns `Dom\HTMLDocument` | Use the new DOM classes (`Dom\Element`, `Dom\XPath`, …). Old and new DOM classes can not be mixed. |
| `getTagById()`, `getTags()`, `getTagsByAttribute()`, `getTagsByTagName()` return `DOMElement` objects | return `Dom\Element` objects | `tagName` and `nodeName` are uppercase (`A`) – use `localName` for `a`. `nodeValue` of elements is `NULL` – use `textContent`. `getAttribute()` returns `NULL` for missing attributes. |
| `getAttributesFromElement( DOMElement )` | takes a `Dom\Element` | |
| `getTagsByXPath( '//a' )` | finds nothing: HTML elements are in the HTML namespace | Prefix element names with `html:`, e.g. `//html:a/@href`, or use the new `getTagsBySelector( 'a[href]' )` with CSS selectors. |
| `$errors` held the output of libxml warnings | holds the parse errors, one per line, or `NULL` | |
| invalid tag names, attribute keys or operators in `getTags()` were passed into an XPath query | throw an `InvalidArgumentException` | |

`Net\Site\Crawler` changes for subclasses only: the protected methods `getDocument()`,
`getBaseUrl()` and `getLinksFromDocument()` take and return `Dom\HTMLDocument` instead of
`DOMDocument`. The character set given by the HTTP header `Content-Type` takes precedence over meta
tags, like in browsers. Link labels are read as `textContent`.

### Changes of behaviour

| Class | Change | What to do |
|-------|--------|------------|
| `Net\API\Google\ClosureCompiler`, `Net\API\Google\Sitemap\Submit`, `Net\API\Premailer` | Throw a `DeprecationException` on construction, as announced in 1.1.1 – their services have been shut down. | Remove their usage. |
| `Alg\Obj\MethodFactory` | Calling a protected or private method throws a `BadMethodCallException` unless `$allowProtected` is set. Since PHP 8.1 these methods were called regardless of the flag. | Pass `$allowProtected = TRUE` where intended. |
| `Alg\Randomizer` | Uses a cryptographically secure random engine. `get()` applies the strength set by `configure()` or `$strength` if no strength is given – it was ignored before. Sign pools are split into characters instead of bytes. | Check code relying on the strength being ignored. With multibyte signs (like `§` in the default signs), strings may be longer in bytes than in characters – use `mb_strlen()`. In unique mode, the length must be lower than the number of characters (was: bytes). |
| `Alg\Crypt\PasswordStrength` | Measures the length in characters instead of bytes. Passwords with multibyte characters get lower scores than before. | Check stored scores or thresholds. |
| `Net\Site\Crawler` | `resolveUrl()` resolves links like browsers do (WHATWG URL standard): scheme and host lowercased, default ports removed, spaces and non-ASCII characters percent-encoded, e.g. `ümlaut.html` → `%C3%BCmlaut.html`. | Check code comparing found links with stored URLs. |
| `Net\HTTP\Response\Compressor` | `compressResponse()` returns a compressed copy and leaves the given response unchanged – it added the encoding headers to the original response too. | Use the returned response. |
| `ADT\URL` | `getAbsoluteTo()` leaves the given reference URL unchanged – it was changed before. Cloned URLs have their own parts. | Remove own workarounds, e.g. cloning before the call. |
| `Net\HTTP\Response`, `Net\HTTP\Header\Section` | Clones have their own header fields. | |
| `Net\FTP\Writer` | `copyFile()` uses a temporary file in the system temp folder, not in the current working directory. | |
| `ADT\Collection\Queue` | `top()` and `bottom()` return the first and last element without removing it – they removed it. | Use `pop()` to take the first element. |
| `ADT\Collection\Stack` | `top()` and `bottom()` return the last and first added element without removing it – they removed it. | Use `pop()` to take the top element. There is no replacement for taking the bottom element. |
| `FS\File\CSV\Writer` | Writes CSV as defined in RFC 4180: values with separator, quotes or line breaks are enclosed and quotes are doubled, also in headers. Quotes were escaped by backslash, quotes and line breaks alone were not enclosed. | Do not enclose or escape values yourself. |
| `FS\File\Arc\Zip` | Throws a `RuntimeException` if the archive cannot be opened (e.g. not a ZIP file) – this was ignored. | Catch the exception. |
| `FS\File\CSS\Combiner` | Relative URLs of files imported from subfolders are rewritten (`url(img/a.png)` in `sub/part.css` → `url(sub/img/a.png)`) – only a leading `../` was removed. | Remove own workarounds, e.g. URLs relative to the combined file. |
| `FS\File\VCard\Builder`, `FS\File\VCard\Parser` | Colons are not escaped anymore. Types are read in lowercase (`WORK` → `work`). | Compare types in lowercase. |
| `FS\File\ICal\Builder` | Separates parameters by semicolon (RFC 5545) instead of comma. | |
| `FS\File\INI` | `remove()` returns `FALSE` if there is nothing to remove – it threw a `TypeError` for a missing section. | |
| `FS\File\PHP\Test\Creator` | Rewritten for namespaced classes and PHPUnit 10. The constructor takes source and test namespaces and paths. | Check own templates and subclasses. |
| `FS\Folder\SyntaxChecker` | Checks `*.php` files (was `*.php5`) and prints results in verbose mode only. | Set `SyntaxChecker::$phpExtension` for other extensions. |
| `Alg\ColorConverter` | `html2rgb()` and `html2hsv()` throw an `InvalidArgumentException` for invalid colors – they returned `NULL` values. | Catch the exception. |
| `Alg\Turing\Machine` | `run()` throws a `RuntimeException` after `$maxSteps` (default 1000, was 200) – it stopped silently. | |
| `Net\API\Gravatar` | `getUrl()` returns a plain URL – it was HTML-escaped (`&amp;`). `renderImage()` still escapes it. | Escape the URL when using it in HTML. |
| `Net\HTTP\Response\Compressor`, `Decompressor` | `deflate` uses the zlib format, as defined for HTTP – it was raw deflate data. `decompressResponse()` removes the header `Content-Encoding`. | Decompress with `gzuncompress()` instead of `gzinflate()`. |
| `Net\HTTP\Sniffer\MimeType`, `Encoding` | Support wildcards, further parameters and MIME types with digits, dots and hyphens; compare case-insensitively. `text/html` does not match an allowed type `text` anymore. | |
| `Net\XMPP\JID` | Rejects invalid JIDs like `a@b@c`, accepts a domain with resource. Missing node or resource is `NULL`, not `''`. | Check for `NULL`. |
| `Net\Site\Crawler` | `handleVerbose()` and `handleRecoveredLink()` have the return type `void`. | Add the return type in subclasses. |
| `UI\Image\Graphviz\Renderer` | `saveAsImage()` throws an `OutOfBoundsException` for invalid output types. | |
| `XML\RPC\Client` | Throws a `RuntimeException` for fault responses – they were returned as empty list. | Catch the exception. |
| `XML\DOM\UrlReader` | Accepts Atom and RDF feeds. | |
| `Net\XMPP\XMPPHP\BOSH` | Removed – the class could not be used. | |
| `UI\SVG\Chart` | Graph and legend are rendered once – they were duplicated. | Remove own workarounds. |
| `Alg\Crypt\Caesar` | Keys outside -26..26 rotate correctly – they produced non-letters. | Texts encrypted with such keys can not be decrypted with 1.2. |
| `FS\File`, `FS\File\Writer`, `FS\File\Editor`, `FS\File\INI` | The permission mode for new files is applied – it was ignored, files got the umask default. `File` uses `NULL` (umask) as default instead of `0777`; `Writer`, `Editor` and `INI` apply their documented default `0640`. | Pass the mode you need, e.g. `0644` for files read by other users (web server). |
| `ADT\URL` | Getters return `''` for unset parts, `create()` without URL throws an `InvalidArgumentException`. `setPath()` resolves nested `../` correctly (`/a/b/../c` → `/a/c`, was `/a//c`). | |
| `ADT\Graph\DirectedWeighted` | `getEdge()` returns `NULL` for a missing edge, like its parent class – it threw a `TypeError`. | Check for `NULL`. |
| `Alg\Parcel\Packer` | `calculatePackage()` finds a larger packet if the next one is still too small – it looped endlessly. Articles without volume or not fitting any packet throw an `InvalidArgumentException` or `OutOfRangeException`. | |
| `Alg\Text\Filter` and other regex-based methods | A failing regular expression throws a `RuntimeException` instead of returning `NULL` or an empty string. | |
| `Net\CURL` | `setOption()` throws an `InvalidArgumentException` for unknown options or values `curl_setopt()` rejects – these were ignored or caused a `TypeError`. | |
| `XML\Atom\Parser`, `XML\Atom\Reader` | Entry content and channel title/subtitle are text constructs (arrays with `content`, `type`, `lang`, `base`); `xml:lang` and `xml:base` are read. `getEntryContent()` and `getChannelSubtitle()` work – they threw a `TypeError`. | |
| `XML\DOM\Parser` | `parse()` uses the document element as root – documents starting with a DOCTYPE or processing instruction got the wrong root. | |
| many classes | Using an object before it is ready (no connection, no image, no file loaded, closed cURL session) throws a `RuntimeException` or `LogicException` with a clear message instead of a `TypeError`. | Catch these exceptions where you caught `TypeError` before. |
| `Net\Reader` | Requests time out after 30 seconds, connecting after 10 seconds, as announced in 1.1.1 – there was no limit. A global timeout set by `Net\CURL::setTimeOut()` still applies instead. `setTimeout( 0 )` means no limit, even if a global timeout is set. This also applies to classes reading URLs via `Net\Reader`, like the RSS and Atom readers. | Use `setTimeout()` for slow services or large downloads. For static methods like `Reader::readUrl()`, pass `[CURLOPT_TIMEOUT => 120]` or set the global timeout. |
| `Net\Reader` | Sends the user agent `CeusMedia-Common/1.2 Net\Reader`. | Set your own with `setUserAgent()` if a service expects a certain one. |
| `Net\Reader` | `getHeader( $name )` returns the value of the header (case-insensitive, repeated fields joined by comma) – it threw an `InvalidArgumentException` for every name before. | Remove workarounds looping over `getHeaders()`. |
| `Net\HTTP\Reader` | `get()` returns status and headers of the response, binary bodies are kept, options of one request do not stick to later requests, `post()` keeps values starting with `@`. | Remove workarounds like `getCurlInfo( 'http_code' )` or a new reader per request. |
| `XML\DOM\PEAR\PackageReader` | `getPackageDataFromXmlFile()` always returns the key `releases` (empty list if there are none); the always empty key `release` is removed. | Read `releases` instead of `release`. |
| `CLI\Application` | Parameters with numeric names (like `5=x`) are parameters – they were taken as commands. | |
| `Loader`, `CLI\ArgumentParser` | `registerNew()`, `registerAutoloader()`, `unregisterAutoloader()` and `parseArguments()` carry `#[\Deprecated]`: PHP reports each call as `E_USER_DEPRECATED`. | Use `new Loader(…)`, `register()`, `unregister()`, `ArgumentParser::parse()` or `parseFromCurrentCall()`. |
| several classes | Failures of PHP functions returning `false` throw a `RuntimeException`; invalid arguments which caused a `ValueError` (image size below 1, color value out of range, empty delimiter, length below 1) throw an `InvalidArgumentException`. | Catch these exceptions where you caught `ValueError` or `TypeError` before. |

**Ignored results:** methods returning a modified copy instead of changing the object are marked
with `#[\NoDiscard]`. Calling them without using the result raises a warning, because the call has
no effect then:

```php
$mask->with( 4 );				//  warning: $mask is not changed
$mask = $mask->with( 4 );		//  correct
```

Affected: `ADT\Bitmask::with()`, `ADT\Bitmask::without()`, `ADT\Collection::mapToCopy()`,
`Net\HTTP\Response\Compressor::compressResponse()`.

**Hidden credentials:** passwords, API keys and proxy credentials are marked with
`#[\SensitiveParameter]` and appear as `SensitiveParameterValue` objects in stack traces and in
`debug_backtrace()`. Error handlers reading these arguments will not get the values anymore.

## From 1.1.0 to 1.1.1

A bugfix and security release. Apart from secure defaults, changes of behaviour which would break
existing code are held back for 1.2. Please check:

| Change | What to do |
|--------|------------|
| `Net\Reader` and `Net\HTTP\CrossDomainProxy` verify TLS certificates and hosts by default. This also applies to classes reading URLs via `Net\Reader`, like `XML\DOM\UrlReader`, the RSS and Atom readers, `XML\FeedIdentifier` and `Net\Site\Crawler`. | Requests to hosts with self-signed or invalid certificates fail now. Fix the certificate or disable verification explicitly: `setVerifyPeer( FALSE )` and `setVerifyHost( FALSE )` on `Net\Reader`, `setVerifySsl( FALSE )` on `CrossDomainProxy`. |
| `Net\CURL` only allows HTTP and HTTPS, also for redirects. | Read local files directly instead of using `file://` URLs. |
| `Net\AtomServerTime` applied the time difference with the wrong sign. | Delete existing sync files (default `AtomServerTime.diff`). |
| `Net\Reader` sends the user agent `CeusMedia-Common/1.1 Net\Reader`. | Set your own with `setUserAgent()` if a service expects a certain one. |
| `Alg\Search\Binary::search()` returns `-1` if nothing is found. | Check for `-1`. |
| `FS\Folder\Editor::move()` switches the editor to the moved folder (`archive/<name>`), not to the target path. | Remove own workarounds, e.g. a new editor for the moved folder. |
| `Env::set()` and `Env::load()` store values without surrounding quotes. | Remove own workarounds stripping quotes from `Env::get()`. |
| `FS\File\Arc\Gzip` and `FS\File\Arc\TarGzip` write the gzip format (zlib before). Older files are still read. | Files written now can not be read by version 1.1.0 or older – update all applications sharing these files. |
| `FS\File\Backup::store()` saves the first backup as version 0. | |
| `Net\API\DDNSS::update()` throws a `RuntimeException` on failure instead of ending the script. | Catch the exception. |
| `FS\File\ICal\Parser` returns values as UTF-8 (they were converted to ISO-8859-1). | Remove own conversions. |
| `XML\DOM\SyntaxValidator` checks well-formedness only and does not load DTDs. | |
| `Net\API\Google\ClosureCompiler`, `Net\API\Google\Sitemap\Submit` and `Net\API\Premailer` are deprecated – their services have been shut down. | Remove their usage; they will throw a `DeprecationException` in 1.2. |

## From 1.0 to 1.1

Version 1.1 requires PHP 8.3 and declares strict types in all classes.

- **Strict types:** scalar values are no longer coerced inside the library. Passing an `int` where a
  `string` is expected raises a `TypeError`.
- **Native types:** return, parameter and property types were added where the doc blocks were
  unambiguous. Subclasses overriding such methods must declare compatible types, otherwise they will
  not load. Hook methods documented as "to be overridden" were left untyped.
- **No compatibility layer:** `src/compat8.php` and `src/compat9.php` for code written for 0.8.x and
  0.9.x are removed, as well as the old tools (Migrator, Compatibility, Go).
- **Exceptions instead of empty results:** failing compression in `FS\File\Arc\Bzip`, `FS\File\Arc\Gzip`,
  `FS\File\PHP\Encoder` and `Net\HTTP\Response\Compressor`, failing conversion in
  `Alg\Text\EncodingConverter` and several failing file operations throw exceptions.
- **Deprecated methods throw a `DeprecationException`:** `CLI::checkIsHeadless()` and
  `CLI::checkIsCli()` – use `Env::checkIsHeadless()`, `Env::isHeadless()`, `Env::checkIsCli()` and
  `Env::isCli()`; `Loader::registerNew()` – use `new Loader(…)` or `Loader::create(…)`.

Changes of single classes:

| Class | Change |
|-------|--------|
| `Alg\UnitParser` | `M`/`MB` and `G`/`GB` are powers of 10, `MiB` and `GiB` powers of 2, `kiB` is 1024. Lowercase `m` and `g` are not supported anymore. |
| `Net\HTTP\Request` | `isAjax()` checks the value of header `X-Requested-With` – use `isAjax( FALSE )` to check for presence only. |
| `FS\File\Arc\Tar` | the file mode of opened archives is an `int`. |
| `ADT\Collection\PriorityQueue` | `enqueue()` takes the priority as `int`. |
| `XML\DOM\Node` | `__get()` is typed `string\|array\|NULL`. |
| `UI\Image\Graphviz\Graph` | `renderOptions()` takes one merged options array. |
