The upgrade instructions are available at [Oro documentation website](https://doc.oroinc.com/master/backend/setup/upgrade-to-new-version/).

The current file describes significant changes in the code that may affect the upgrade of your customizations.

## UNRELEASED

### Changed

#### CookieConsentBundle
* The storefront cookie banner (`.cookie-banner-view`) switches between one and two columns with a container query instead of the `mobile` media query. `.cookie-banner-view__inner-container` is a size container (`$cookie-banner-view-container-name`, `$cookie-banner-view-container-type`), and `.cookie-banner-view__description` is a CSS grid: one column with a full-width accept button by default, and two columns (the text and a button of its own width) when the container is at least `$cookie-banner-view-two-columns-min-width` (640px by default) wide.
* The side padding of the cookie banner is `$cookie-banner-view-padding-inline` (16px) by default and `$cookie-banner-view-desktop-padding-inline` (28px) from the `desktop-small` breakpoint.
* Replaced the `$cookie-banner-view-inner-offset` SCSS variable with `$cookie-banner-view-padding-block` and `$cookie-banner-view-padding-inline`.
* Changed the default value of `$cookie-banner-view-description-display` from `flex` to `grid`.

### Added

#### CookieConsentBundle
* Added SCSS variables of the cookie banner layout: `$cookie-banner-view-container-name`, `$cookie-banner-view-container-type`, `$cookie-banner-view-description-grid-template-columns`, `$cookie-banner-view-description-gap`, `$cookie-banner-view-two-columns-min-width`, `$cookie-banner-view-desktop-padding-inline`, `$cookie-banner-view-description-two-columns-grid-template-columns`, `$cookie-banner-view-two-columns-button-width`, `$cookie-banner-view-button-width`.

### Removed

#### CookieConsentBundle
* Removed the SCSS variables of the `mobile` breakpoint of the cookie banner: `$cookie-banner-view-mobile-padding-x`, `$cookie-banner-view-padding-y`, `$cookie-banner-view-mobile-padding`, `$cookie-banner-view-close-mobile-offset`, `$cookie-banner-view-title-mobile-padding-bottom`, `$cookie-banner-view-description-mobile-flex-direction`, `$cookie-banner-view-actions-mobile-width`, `$cookie-banner-view-actions-mobile-margin`, `$cookie-banner-view-button-mobile-width`. Use `$cookie-banner-view-padding-inline` and `$cookie-banner-view-button-width` instead.
* Removed the `$cookie-banner-view-inner-container-display`, `$cookie-banner-view-inner-container-align-items` and `$cookie-banner-view-inner-container-justify-content` SCSS variables. `.cookie-banner-view__inner-container` is no longer a flex container.
* Removed the `$cookie-banner-view-actions-offset` SCSS variable. The space between the text and the button is set by `$cookie-banner-view-description-gap`.
