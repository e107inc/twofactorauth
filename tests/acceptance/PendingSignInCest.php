<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** A sign-in that ended before the code, because the password has changed or the database gave no answer. */
class PendingSignInCest extends TwoFactorAuthTest
{
	const VERIFY = '/e107_plugins/twofactorauth/verify.php';
	const EXPIRED = 'Your sign-in has expired';
	const FAILED = 'could not check whether your account needs a code';

	public function itEndsWhenThePasswordChanges(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWaitingWithAnOldPassword($I);

		$this->enterCode($I, $this->codeFor($alice['key']), 'enter-totp-login');

		$this->seeThatItHasExpired($I);
		$I->amOnPage(self::SETUP);
		$I->dontSeeElement('button[name=enter-totp-disable]');
	}

	public function theRecoveryPageSaysSoToo(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWaitingWithAnOldPassword($I);

		$I->amOnPage('/e107_plugins/twofactorauth/recovery.php');

		$this->seeThatItHasExpired($I);
	}

	public function aClosedSiteSaysSoToo(AcceptanceTester $I)
	{
		$this->haveMemberWaitingWithAnOldPassword($I);

		foreach (array('maintainance_flag', 'membersonly_enabled') as $mode)
		{
			$I->haveSitePrefUntilAfter($mode, 1);
			$I->amOnPage(self::VERIFY);
			$this->seeThatItHasExpired($I);
			$I->haveSitePref($mode, 0);
		}
	}

	public function itFailsWhenTheDatabaseGivesNoAnswer(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$db = $I->getDbModule()->_getDbh();
		$I->amOnPage('/login.php');
		$I->fillField('username', 'alice');
		$I->fillField('userpass', 'alice');

		$db->exec('RENAME TABLE e107_user_extended TO e107_user_extended_away');
		$I->click('userlogin');
		$db->exec('RENAME TABLE e107_user_extended_away TO e107_user_extended');

		$I->see(self::FAILED);
		$I->dontSeeElement('input[name=totp]');

		$I->click('a[href$="/login.php"]');
		$this->submitLoginForm($I, 'alice');
		$this->enterCode($I, $this->codeFor($alice['key']), 'enter-totp-login');
		$I->seeSignedInAs('alice');
	}

	public function aSignInFromTheCodePageLeadsBackToTheLoginPage(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWaitingWithAnOldPassword($I);

		foreach (array(self::VERIFY, '/tfa/verify/?x', '/e107_plugins/twofactorauth/recovery.php') as $page)
		{
			$I->updateInDatabase('e107_user', array('user_password' => $alice['password']), array('user_id' => $alice['id']));
			$this->submitLoginForm($I, 'alice');
			$I->sendPostRequest($page, array('username' => 'alice', 'userpass' => 'alice', 'userlogin' => 'Sign In', 'e-token' => $I->grabToken()));
			$I->updateInDatabase('e107_user', array('user_password' => $alice['another']), array('user_id' => $alice['id']));

			$I->amOnPage(self::VERIFY);
			$this->seeThatItHasExpired($I);
		}
	}

	private function haveMemberWaitingWithAnOldPassword(AcceptanceTester $I): array
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->submitLoginForm($I, 'alice');
		$I->seeElement('input[name=totp]');
		$alice['password'] = $I->grabFromDatabase('e107_user', 'user_password', array('user_id' => $alice['id']));
		$alice['another'] = password_hash('another', PASSWORD_BCRYPT, array('cost' => 4));
		$I->updateInDatabase('e107_user', array('user_password' => $alice['another']), array('user_id' => $alice['id']));

		return $alice;
	}

	private function seeThatItHasExpired(AcceptanceTester $I): void
	{
		$I->see(self::EXPIRED);
		$I->seeElement('a[href$="/login.php"]');
		$I->dontSeeElement('input[name=totp]');
		$I->dontSeeElement('.navbar');
	}
}
