# Two-Factor Authenthication (2FA) for e107 

This plugin adds Two Factor Authentication (2FA) to an e107 installation. It can be used in combination with any [authentication app](https://github.com/e107inc/twofactorauth/#recommended-authenticator-applications) on your (mobile) device. 

It makes use of the [TwoFactorAuth Library by RobThree](https://github.com/RobThree/TwoFactorAuth).

## Features
### Current features
* 2FA support for login (both user and admin)
* Recovery codes, for signing in and, unless the site turns that off, for switching 2FA off without the app
* Admins can disable 2FA for a specific user (as fallback)
* Ability to change "Label" (used in the authentication application) in preferences

### Features planned for future releases: 
* See [Issue tracker](https://github.com/e107inc/twofactorauth/issues?q=is%3Aopen%20is%3Aissue%20type%3AFeature%20label%3A%22status%3A%20planned%22) 

## Requirements ##
* e107 v2.3.1+ 
* PHP 8.2+

## Recommended authenticator applications
* [2FAS](https://2fas.com/)
* [Google Authenticator](https://support.google.com/accounts/answer/1066447)
* [Duo Mobile](https://duo.com/product/multi-factor-authentication-mfa/duo-mobile-app)
* [Microsoft Authenticator](https://www.microsoft.com/en-us/p/microsoft-authenticator)
* [FreeOTP](https://freeotp.github.io/)
* [Yandex.Key](https://yandex.com/support/passport/authorization/twofa.html)

## How to get help? ##
* First, **search the documentation** [here](#) - *documentation will be added asap*
* Then, if you cannot find the answer to your question, please submit a new issue in the issue tracker [here](https://github.com/e107inc/twofactorauth/issues)

## Bugs &  feature requests ##
* Bug reports and feature requests are very welcome! 
* Use the [issue tracker](https://github.com/e107inc/twofactorauth/issues)

## Translation ##
* In case you want to translate this plugin to your language, please [fork this Github repository](https://help.github.com/articles/fork-a-repo) and submit a [pull-request](https://help.github.com/articles/using-pull-requests).

## Tests ##
The tests click through the plugin's pages on a site that [e107's own test tool](https://github.com/e107inc/e107/tree/master/e107_tests) sets up. It needs Docker. In a checkout of e107 with this plugin in `e107_plugins/twofactorauth`, link them into e107's tests, then run them:

```sh
mkdir e107_tests/tests/acceptance/twofactorauth
ln -sr e107_plugins/twofactorauth/tests/acceptance/*Cest.php e107_tests/tests/acceptance/twofactorauth/
e107_tests/bin/e107-tests up --php 8.2
e107_tests/bin/e107-tests run acceptance tests/acceptance/twofactorauth
e107_tests/bin/e107-tests down
```

## Changelog ##
See the **releases** section [here](https://github.com/e107inc/twofactorauth/releases)
