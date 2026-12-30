<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** Forms that come back with values the plugin's pages don't offer. */
class PostedValuesCest extends TwoFactorAuthTest
{
	const FIELD = 'user_plugin_twofactorauth_secret';
	const FIELD_BEFORE = 'user_plugin_twofactorauth_secret_key';
	const OTHER_KEY = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
	const SAYS = 'can only be switched on and off on its own page';
	const LIST = '/e107_plugins/twofactorauth/admin_config.php?mode=main&action=list';

	public function theSettingsFormDoesNotChangeTheKey(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');

		foreach (array('', self::OTHER_KEY) as $value)
		{
			$this->signInWithACode($I, $alice['key']);
			$I->updateInDatabase('e107_user', array('user_hideemail' => 1), array('user_id' => $alice['id']));
			$I->saveUserSettings('alice@example.com', array('ue' => array(self::FIELD => $value)));
			$I->seeInDatabase('e107_user', array('user_id' => $alice['id'], 'user_hideemail' => 0));
		}

		$this->signInWithACode($I, $alice['key']);
	}

	public function theSettingsFormDoesNotChangeItThroughTheOldField(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');

		foreach (array('', self::OTHER_KEY) as $value)
		{
			$this->signInWithACode($I, $alice['key']);
			$I->updateInDatabase('e107_user', array('user_hideemail' => 1), array('user_id' => $alice['id']));
			$I->saveUserSettings('alice@example.com', array('ue' => array(self::FIELD_BEFORE => $value)));
			$I->see(self::SAYS);
			$I->seeInDatabase('e107_user', array('user_id' => $alice['id'], 'user_hideemail' => 1));
		}

		$this->signInWithACode($I, $alice['key']);
	}

	public function theSwitchOffButtonAnswersWithANumber(AcceptanceTester $I)
	{
		$I->loginAsDelegatedAdmin('boss', '0');
		$I->amOnPage(self::LIST);

		$I->sendPostRequest(self::LIST, array('e-token' => $I->grabToken(), 'disable_tfa' => array('9<i id=probe>' => '1')));

		$I->seeInSource('already disabled for User ID 9...');
		$I->dontSeeInSource('id=probe');
	}

	public function theSettingsFormSaysWhereToSwitchItOn(AcceptanceTester $I)
	{
		$I->haveMember('alice', 'alice');
		$I->loginAsMember('alice', 'alice');

		foreach (array('', self::OTHER_KEY) as $value)
		{
			$I->saveUserSettings('alice@example.com', array('ue' => array(self::FIELD_BEFORE => $value)));
			$I->see(self::SAYS);
		}

		$I->amOnPage(self::SETUP);
		$I->seeElement('button[name=enter-totp-enable]');
	}

	public function theSignUpFormSaysSoToo(AcceptanceTester $I)
	{
		$I->haveSitePrefUntilAfter('user_reg', 1);
		$I->haveSitePrefUntilAfter('signcode', 0);
		$I->amOnPage('/signup.php');

		$I->sendPostRequest('/signup.php', array('e-token' => $I->grabToken(), 'register' => '1', 'loginname' => 'carol', 'ue' => array(self::FIELD_BEFORE => self::OTHER_KEY)));

		$I->see(self::SAYS);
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
