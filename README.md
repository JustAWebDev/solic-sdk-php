# SDK for the Solic Service
An SDK for the Solic service. The Solic service is a form spam protection service that analysis form content to determine if it's spam.

To install the dependency:

```
composer require justawebdev/solic-sdk-php
```

Look at `examples/index.php` for an example implementation.

## Compatibility

The SDK requires PHP 8.3 or newer (previously PHP 8.1 or newer). The current
suite was run on PHP 8.3 only, with the locked Guzzle 8.x; other PHP versions
were not run. Earlier results on other PHP versions and dependency
profiles (minimum/newer allowed dependencies) were obtained with the previous,
Blade-based dependency graph and are historical only; they have not been
re-run and are not claimed here.

Form rendering uses a dependency-free plain PHP template (`src/views/form.php`)
with the same HTML escaping rules as Blade's `{{ }}` (`htmlspecialchars` with
`ENT_QUOTES | ENT_SUBSTITUTE`, so malformed UTF-8 becomes U+FFFD). The SDK no longer depends
on `jenssegers/blade` or any Illuminate package, so it does not constrain the
Laravel version of the host application, and rendering no longer writes a
compiled-view cache. Output matches the previous Blade rendering apart from
insignificant whitespace.

The SDK's only HTTP dependency is Guzzle, constrained to `^7.15.2 || ^8.0`. The
suite was run against the locked Guzzle 8.x; Guzzle 7 has not been tested in
this run.

Consumers resolve dependencies from `composer.json`; they do not inherit this
library's lockfile.

## Running the tests

Install the development dependencies and run PHPUnit:

```sh
composer install
composer test
```

The suite requires PHP 8.3 or newer and the PHP extensions required by PHPUnit
10, including `dom`, `mbstring`, `xml`, and `xmlwriter`. To see each test's name:

```sh
composer test -- --testdox
```

The tests use Guzzle's mock HTTP handler rather than contacting Solic. No API
key, live account, web server, or database is required. They exercise the real
SDK request-building code and render the actual form template.

The suite covers:

- Default/custom service URLs, endpoints, authentication headers, and response streams.
- Submission JSON, explicit IP/user-agent values, and fallbacks to `$_SERVER`.
- Preservation of caller data and propagation of HTTP/connection exceptions.
- JSON/object form responses, field types, CSRF fields, and honeypot markup.
- HTML escaping and the explicit opt-in for trusted, unescaped content.

Rendering needs no writable directory. These are offline behavior tests, not live API integration
or browser tests. They do not establish how the API handles invalid credentials
or submissions, or guarantee that honeypots stop spam.
