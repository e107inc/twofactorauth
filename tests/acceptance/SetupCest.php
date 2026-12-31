<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** Switching two-factor authentication on, from the first look at the QR code to the code that confirms it. */
class SetupCest extends TwoFactorAuthTest
{
	const WRONG = 'abcdef';

	public function _before(AcceptanceTester $I)
	{
		parent::_before($I);

		$I->haveMember('alice', 'alice');
		$I->loginAsMember('alice', 'alice');
	}

	public function theKeyStaysAfterAWrongCode(AcceptanceTester $I)
	{
		$I->amOnPage(self::SETUP);
		$key = $this->grabKey($I);
		$picture = $I->grabAttributeFrom('img.center-block', 'src');

		$this->enterFirstCode($I, self::WRONG, 'alice');

		$I->see('The 6-digit code you entered is incorrect');
		$I->assertSame($key, $this->grabKey($I));
		$I->assertSame($picture, $I->grabAttributeFrom('img.center-block', 'src'));

		$this->enterFirstCode($I, $this->codeFor($key), 'alice');

		$I->see('has been succesfully enabled');
	}

	public function aWrongPasswordDoesNotSwitchItOn(AcceptanceTester $I)
	{
		$I->amOnPage(self::SETUP);
		$key = $this->grabKey($I);

		$this->enterFirstCode($I, $this->codeFor($key), 'not alice');

		$I->see('The password is incorrect');
		$this->enterFirstCode($I, $this->codeFor($key), 'alice');
		$I->see('has been succesfully enabled');
	}

	public function theSixthPasswordIsRefusedAlthoughItIsRight(AcceptanceTester $I)
	{
		$I->amOnPage(self::SETUP);
		$key = $this->grabKey($I);

		for ($i = 0; $i < 5; $i++)
		{
			$this->enterFirstCode($I, self::WRONG, 'not alice');
			$I->see('The password is incorrect');
		}

		$this->enterFirstCode($I, $this->codeFor($key), 'alice');

		$I->see('Too many wrong passwords or codes');
		$I->seeElement('button[name=enter-totp-enable]');
	}

	public function openingThePageAgainGivesAnotherKey(AcceptanceTester $I)
	{
		$I->amOnPage(self::SETUP);
		$first = $this->grabKey($I);
		$this->enterFirstCode($I, self::WRONG, 'alice');

		$I->amOnPage(self::SETUP);
		$I->assertNotSame($first, $this->grabKey($I));

		$this->enterFirstCode($I, $this->codeFor($first), 'alice');
		$I->see('The 6-digit code you entered is incorrect');
		$I->see("If this isn't the QR code you scanned, delete the entry in your app and scan this one.");
	}

	public function theKeyOfAFinishedSetupIsGone(AcceptanceTester $I)
	{
		$first = $this->switchOn($I, 'alice');
		$I->amOnPage(self::SETUP);
		$this->enterCode($I, $this->codeFor($first), 'enter-totp-disable');
		$I->see('has been succesfully disabled');

		$this->sendCodeWithoutOpeningThePage($I, $this->codeFor($first), 'alice');
		$I->see('The 6-digit code you entered is incorrect');
	}

	public function anotherMemberInTheSameBrowserCannotFinishTheSetup(AcceptanceTester $I)
	{
		$bob = $I->haveMember('bob', 'bob');
		$I->resetAllCookies();
		$I->loginAsAdmin();
		$I->amOnPage(self::SETUP);
		$key = $this->grabKey($I);

		$I->sendPostRequest('/e107_admin/users.php?mode=main&action=list', array(
			'useraction' => 'loginas',
			'userid'     => $bob,
			'e-token'    => $I->grabFreshAdminToken('/e107_admin/users.php'),
		));

		$this->sendCodeWithoutOpeningThePage($I, $this->codeFor($key), 'bob');
		$I->seeInSource('bob');
		$I->see('The 6-digit code you entered is incorrect');
	}

	private function sendCodeWithoutOpeningThePage(AcceptanceTester $I, string $code, string $password): void
	{
		$I->amOnPage('/usersettings.php');
		$I->sendPostRequest(self::SETUP, array(
			'totp'              => $code,
			'currentpassword'   => $password,
			'enter-totp-enable' => '1',
			'e-token'           => $I->grabToken(),
		));
	}
}
