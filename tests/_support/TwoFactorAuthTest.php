<?php

namespace E107\Plugins\twofactorauth\Tests;

use AcceptanceTester;
use RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;
use RobThree\Auth\TwoFactorAuth;

require_once(__DIR__.'/../../vendor/autoload.php');

/** A site with the plugin installed, until the test ends. */
abstract class TwoFactorAuthTest
{
	const SETUP = '/e107_plugins/twofactorauth/setup.php';

	/** @var int[] the time step of the last code that {@see TwoFactorAuthTest::codeFor()} gave for each key */
	private $steps = array();

	public function _before(AcceptanceTester $I)
	{
		$I->havePluginInstalled('twofactorauth');
	}

	public function _after(AcceptanceTester $I)
	{
		$I->resetAllCookies();
		$I->restoreSitePrefs();
		$I->dropPluginInstall('twofactorauth');
	}

	/**
	 * Add a member whose password is their name, switch two-factor authentication on for them, and sign the browser out.
	 *
	 * @param array $row user columns to set differently
	 * @return array{id: int, key: string, recovery: string[]}
	 */
	protected function haveMemberWithTwoFactor(AcceptanceTester $I, string $name, array $row = array()): array
	{
		$id = $I->haveMember($name, $name, $row);
		$I->loginAsMember($name, $name);
		$key = $this->switchOn($I, $name);
		preg_match_all('/\b[0-9A-Z]{4}(?:-[0-9A-Z]{4}){3}\b/', $I->grabPageSource(), $recovery);
		$I->resetAllCookies();

		return array('id' => $id, 'key' => $key, 'recovery' => $recovery[0]);
	}

	protected function submitLoginForm(AcceptanceTester $I, string $name): void
	{
		$I->amOnPage('/login.php');
		$I->fillField('username', $name);
		$I->fillField('userpass', $name);
		$I->click('userlogin');
	}

	/** The key as the setup page prints it for typing into an app. */
	protected function grabKey(AcceptanceTester $I): string
	{
		return str_replace(' ', '', $I->grabTextFrom('p.font-italic'));
	}

	/** What an authenticator app that holds $key shows about now. Each call gives a later code, up to four within half a minute, because the plugin accepts each one once. */
	protected function codeFor(string $key): string
	{
		$this->steps[$key] = max(intdiv(time(), 30) - 1, ($this->steps[$key] ?? 0) + 1);

		return (new TwoFactorAuth(new EndroidQrCodeProvider()))->getCode($key, $this->steps[$key] * 30);
	}

	/** @return string the key of $name, who is signed in */
	protected function switchOn(AcceptanceTester $I, string $name): string
	{
		$I->amOnPage(self::SETUP);
		$key = $this->grabKey($I);
		$this->enterFirstCode($I, $this->codeFor($key), $name);
		$I->see('has been succesfully enabled');

		return $key;
	}

	protected function enterFirstCode(AcceptanceTester $I, string $code, string $password): void
	{
		$I->fillField('currentpassword', $password);
		$this->enterCode($I, $code, 'enter-totp-enable');
	}

	protected function enterCode(AcceptanceTester $I, string $code, string $button): void
	{
		$I->fillField('totp', $code);
		$I->click('button[name='.$button.']');
	}
}
