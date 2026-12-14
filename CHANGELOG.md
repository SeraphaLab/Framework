# Changelog

## [2.2.0](https://github.com/SeraphaLab/Framework/compare/2.1.0...2.2.0) (2026-12-14)


### Features

* **middleware:** adopt PSR-15 style signature and add redirect helper ([43dc7cf](https://github.com/SeraphaLab/Framework/commit/43dc7cfee4bf12d145718d446415fbd4f213f907))

## [2.1.0](https://github.com/SeraphaLab/Framework/compare/2.0.0...2.1.0) (2026-12-14)


### Features

* **routing:** generate redirect URLs and bind typed route parameters ([5162b0d](https://github.com/SeraphaLab/Framework/commit/5162b0d383d329a3d2500235d47895d1a6149ef9))

## [2.0.0](https://github.com/SeraphaLab/Framework/compare/1.3.0...2.0.0) (2026-12-14)


### ⚠ BREAKING CHANGES

* **routing:** Template::render() returns string instead of void and throws carry0987\Template\Exception\TemplateException when a template is missing. Controllers must return Response, string or array.

### Features

* **routing:** normalize action results and return rendered templates ([5eaece3](https://github.com/SeraphaLab/Framework/commit/5eaece3c49395f2d5182f5ce9157cf1bf5e87d58))

## [1.3.0](https://github.com/SeraphaLab/Framework/compare/1.2.15...1.3.0) (2026-10-02)


### Features

* **routing:** add response pipeline ([bc19e84](https://github.com/SeraphaLab/Framework/commit/bc19e842d11870af37645e2de7e88d19b3a2fb63))

## [1.2.15](https://github.com/SeraphaLab/Framework/compare/1.2.14...1.2.15) (2026-09-29)


### Bug Fixes

* **ci:** test minimum supported PHP version ([e08947c](https://github.com/SeraphaLab/Framework/commit/e08947c1f6dc06f1a3800b3d6d7c9cd7bbbf91ed))


### Miscellaneous Chores

* **deps:** update dependency constraints ([d8d8afb](https://github.com/SeraphaLab/Framework/commit/d8d8afb57860661f9f732bb2fc0280da7f69a12c))

## [1.2.14](https://github.com/SeraphaLab/Framework/compare/1.2.13...1.2.14) (2026-08-08)


### Bug Fixes

* **core:** tighten container typing and stabilize dispatcher initialization ([774fc4e](https://github.com/SeraphaLab/Framework/commit/774fc4eaa373c4e3c6e1fc43b27c2bdeb0b31e05))

## [1.2.13](https://github.com/SeraphaLab/Framework/compare/1.2.12...1.2.13) (2026-07-28)


### Bug Fixes

* **CI:** Use manifest mode for release ([69635da](https://github.com/SeraphaLab/Framework/commit/69635da43461e4830aa5d497c35e6703394fbb84))

## [1.2.12](https://github.com/SeraphaLab/Framework/compare/1.2.11...v1.2.12) (2026-07-28)


### Bug Fixes

* **CI:** Optimize version extractor ([67d7047](https://github.com/SeraphaLab/Framework/commit/67d70474d7e6ccf22046e9cd8ff8c559afec9743))

## [1.2.11](https://github.com/SeraphaLab/Framework/compare/1.2.10...v1.2.11) (2026-07-28)


### Bug Fixes

* **CI:** Add version extractor ([67bd5d6](https://github.com/SeraphaLab/Framework/commit/67bd5d600890c685fbea10e511b9f9924a22ef23))
* **CI:** Add version name ([a715c71](https://github.com/SeraphaLab/Framework/commit/a715c71e54a144ec91162dffcd5fcfd78f477a77))
* **CI:** Update version number for release ([e93a727](https://github.com/SeraphaLab/Framework/commit/e93a72788544cba60eb5c430414cb50a92cc5937))

## [1.2.10](https://github.com/SeraphaLab/Framework/compare/1.2.9...v1.2.10) (2026-07-28)


### Bug Fixes

* **CI:** Fix release workflow ([c7ddf1d](https://github.com/SeraphaLab/Framework/commit/c7ddf1d51242f707ecec1d00964626fc71c32660))

## [1.2.9](https://github.com/SeraphaLab/Framework/compare/1.2.8...v1.2.9) (2026-07-28)


### Bug Fixes

* Add release workflow ([a78f207](https://github.com/SeraphaLab/Framework/commit/a78f20713e76591f977ed5dcc66be2d98c95d9f7))
