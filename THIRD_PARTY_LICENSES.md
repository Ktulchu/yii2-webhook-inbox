# Third-party licenses

This package is distributed under the [MIT License](LICENSE), with both existing copyright notices preserved. Its distribution contains source and project documentation. Third-party dependencies and MySQL Server are installed separately and are outside the package distribution. No third-party binaries or vendor directory are shipped.

The manifest directly requires PHP, PDO and PDO MySQL as platform components and `yiisoft/yii2` as a Composer package. The following inventory records the locked Yii2 Basic 2.0.55 environment from the [independent acceptance](https://github.com/Ktulchu/yii2-webhook-inbox/pull/1#issuecomment-7405909540). An application can resolve a different dependency set.

## Runtime packages

The license texts in the installed runtime packages were inspected, including the assets fetched through Asset Packagist. The Basic application template itself is BSD-3-Clause.

| Package | Tested version | License |
|---|---|---|
| bower-asset/inputmask | 5.0.10 | MIT |
| bower-asset/jquery | 3.7.1 | MIT |
| bower-asset/punycode | v2.3.1 | MIT |
| bower-asset/yii2-pjax | 2.0.9 | MIT |
| cebe/markdown | 1.2.1 | MIT |
| doctrine/lexer | 3.0.3 | MIT |
| egulias/email-validator | 4.0.5 | MIT |
| ezyang/htmlpurifier | v4.19.1 | LGPL-2.1-or-later |
| psr/container | 2.0.2 | MIT |
| psr/event-dispatcher | 1.0.0 | MIT |
| psr/log | 3.0.2 | MIT |
| symfony/deprecation-contracts | v3.8.1 | MIT |
| symfony/event-dispatcher | v7.4.17 | MIT |
| symfony/event-dispatcher-contracts | v3.8.1 | MIT |
| symfony/mailer | v7.4.24 | MIT |
| symfony/mime | v7.4.24 | MIT |
| symfony/polyfill-intl-idn | v1.43.0 | MIT |
| symfony/polyfill-intl-normalizer | v1.43.0 | MIT |
| symfony/polyfill-mbstring | v1.43.3 | MIT |
| symfony/service-contracts | v3.8.1 | MIT |
| twbs/bootstrap | v5.3.9 | MIT |
| yiisoft/yii2 (direct) | 2.0.55 | BSD-3-Clause |
| yiisoft/yii2-bootstrap5 | 2.0.52 | BSD-3-Clause |
| yiisoft/yii2-composer | 2.0.11 | BSD-3-Clause |
| yiisoft/yii2-symfonymailer | 2.0.4 | BSD-3-Clause |

`bower-asset/punycode` has no license in the Composer inventory. Its installed `LICENSE-MIT.txt` identifies the MIT terms. Inputmask's installed `LICENSE.txt` confirms the MIT license.

### HTML Purifier

The audited Yii2 installation resolves `ezyang/htmlpurifier` v4.19.1 as a transitive dependency. Its `LICENSE` contains LGPL version 2.1, and its source header permits version 2.1 or later. These terms apply to HTML Purifier. Yii2 Webhook Inbox is distributed under MIT and ships no HTML Purifier files.

## Yii2 Basic development packages

These packages were installed by the Basic template for development only. The table records the licenses declared in the audited Composer lockfile.

| Package | Tested version | Declared license |
|---|---|---|
| behat/gherkin | v4.19.0 | MIT |
| codeception/c3 | 2.9.0 | MIT |
| codeception/codeception | 5.3.7 | MIT |
| codeception/lib-asserts | 3.2.1 | MIT |
| codeception/lib-innerbrowser | 4.1.1 | MIT |
| codeception/lib-web | 2.1.1 | MIT |
| codeception/module-asserts | 3.3.0 | MIT |
| codeception/module-filesystem | 3.0.2 | MIT |
| codeception/module-phpbrowser | 3.0.2 | MIT |
| codeception/module-yii2 | 1.1.12 | MIT |
| codeception/stub | 4.3.0 | MIT |
| codeception/verify | 3.4.0 | MIT |
| fakerphp/faker | v1.24.1 | MIT |
| guzzlehttp/guzzle | 7.17.2 | MIT |
| guzzlehttp/promises | 2.6.2 | MIT |
| guzzlehttp/psr7 | 2.13.6 | MIT |
| masterminds/html5 | 2.12.0 | MIT |
| myclabs/deep-copy | 1.14.0 | MIT |
| nikic/php-parser | v5.10.0 | BSD-3-Clause |
| phar-io/manifest | 2.0.4 | BSD-3-Clause |
| phar-io/version | 3.2.1 | BSD-3-Clause |
| phpspec/php-diff | v1.1.3 | BSD-3-Clause |
| phpstan/phpstan | 2.3.7 | MIT |
| phpunit/php-code-coverage | 11.0.12 | BSD-3-Clause |
| phpunit/php-file-iterator | 5.1.1 | BSD-3-Clause |
| phpunit/php-invoker | 5.0.1 | BSD-3-Clause |
| phpunit/php-text-template | 4.0.1 | BSD-3-Clause |
| phpunit/php-timer | 7.0.1 | BSD-3-Clause |
| phpunit/phpunit | 11.5.58 | BSD-3-Clause |
| psr/http-client | 1.0.3 | MIT |
| psr/http-factory | 1.1.0 | MIT |
| psr/http-message | 2.0 | MIT |
| psy/psysh | v0.12.24 | MIT |
| ralouphie/getallheaders | 3.0.3 | MIT |
| sebastian/cli-parser | 3.0.2 | BSD-3-Clause |
| sebastian/code-unit | 3.0.3 | BSD-3-Clause |
| sebastian/code-unit-reverse-lookup | 4.0.1 | BSD-3-Clause |
| sebastian/comparator | 6.3.3 | BSD-3-Clause |
| sebastian/complexity | 4.0.1 | BSD-3-Clause |
| sebastian/diff | 6.0.2 | BSD-3-Clause |
| sebastian/environment | 7.2.1 | BSD-3-Clause |
| sebastian/exporter | 6.3.2 | BSD-3-Clause |
| sebastian/global-state | 7.0.2 | BSD-3-Clause |
| sebastian/lines-of-code | 3.0.1 | BSD-3-Clause |
| sebastian/object-enumerator | 6.0.1 | BSD-3-Clause |
| sebastian/object-reflector | 4.0.1 | BSD-3-Clause |
| sebastian/recursion-context | 6.0.3 | BSD-3-Clause |
| sebastian/type | 5.1.3 | BSD-3-Clause |
| sebastian/version | 5.0.2 | BSD-3-Clause |
| squizlabs/php_codesniffer | 4.0.4 | BSD-3-Clause |
| staabm/side-effects-detector | 1.0.5 | MIT |
| symfony/browser-kit | v7.4.25 | MIT |
| symfony/console | v7.4.24 | MIT |
| symfony/css-selector | v7.4.22 | MIT |
| symfony/dom-crawler | v7.4.22 | MIT |
| symfony/finder | v7.4.25 | MIT |
| symfony/polyfill-ctype | v1.37.0 | MIT |
| symfony/polyfill-intl-grapheme | v1.43.3 | MIT |
| symfony/polyfill-php80 | v1.43.0 | MIT |
| symfony/process | v6.4.49 | MIT |
| symfony/string | v7.4.25 | MIT |
| symfony/var-dumper | v7.4.24 | MIT |
| symfony/yaml | v7.4.25 | MIT |
| theseer/tokenizer | 1.3.1 | BSD-3-Clause |
| yiisoft/yii2-coding-standards | 3.0.2 | BSD-3-Clause |
| yiisoft/yii2-debug | 2.1.28 | BSD-3-Clause |
| yiisoft/yii2-faker | 2.0.5 | BSD-3-Clause |
| yiisoft/yii2-gii | 2.2.7 | BSD-3-Clause |
