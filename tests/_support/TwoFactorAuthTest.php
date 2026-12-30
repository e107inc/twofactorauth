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

	/** Let e107 write its mails to a log for {@see TwoFactorAuthTest::grabMail()} from now on, instead of sending them. */
	protected function haveMailLog(AcceptanceTester $I): void
	{
		$I->haveSitePrefUntilAfter('mail_log_options', '1,1');
		$I->haveProbe('e107_tests_tfa_mail_probe.php', <<<'PHP'
<?php
$_E107['allow_guest'] = true;
require_once(__DIR__.'/class2.php');
{{E107_TEST_PROBE_GUARD}}
header('Content-Type: text/plain');
echo "PROBE_OK\n";

$log = e_LOG.'mailoutlog.log';

if($_GET['act'] === 'clear')
{
	@unlink($log);
}
elseif(is_readable($log))
{
	readfile($log);
}
PHP
		);
		$I->probe('act=clear');
	}

	/** @return string the text of the mails, on one line */
	protected function grabMail(AcceptanceTester $I): string
	{
		return preg_replace('/\s+/', ' ', strip_tags(quoted_printable_decode($I->grabProbe('act=read'))));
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

	/** Get from the code page to the page for recovery codes, and enter one. */
	protected function followLinkAndEnterRecoveryCode(AcceptanceTester $I, string $code): void
	{
		$I->click('here', 'p.font-italic');
		$this->enterRecoveryCode($I, $code);
	}

	protected function enterRecoveryCode(AcceptanceTester $I, string $code): void
	{
		$I->fillField('recovery-code', $code);
		$I->click('button[name=enter-recovery-code]');
	}

	protected function enterCode(AcceptanceTester $I, string $code, string $button): void
	{
		$I->fillField('totp', $code);
		$I->click('button[name='.$button.']');
	}
}
