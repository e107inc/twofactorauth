<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** Where a member's key is kept. */
class SecretCest extends TwoFactorAuthTest
{
	public function savingTheSettingsKeepsTheKey(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->signInWithACode($I, $alice['key']);

		$I->saveUserSettings('alice@example.com');
		$I->seeInDatabase('e107_user', array('user_id' => $alice['id'], 'user_hideemail' => 0));

		$this->signInWithACode($I, $alice['key']);
	}

	public function theKeyInTheOldFieldDoesNotCountBesideTheNewOne(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$I->updateInDatabase('e107_user_extended', array('user_plugin_twofactorauth_secret_key' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'), array('user_extended_id' => $alice['id']));

		$this->signInWithACode($I, $alice['key']);
	}

	private function signInWithACode(AcceptanceTester $I, string $key): void
	{
		$I->resetAllCookies();
		$this->submitLoginForm($I, 'alice');
		$I->seeElement('input[name=totp]');
		$this->enterCode($I, $this->codeFor($key), 'enter-totp-login');
		$I->seeSignedInAs('alice');
	}
}
