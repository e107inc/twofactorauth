<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** One of the plugin's user fields is missing. */
class MissingFieldCest extends TwoFactorAuthTest
{
	const SECRET = 'user_plugin_twofactorauth_secret';
	const SETTINGS_LINK = 'user_plugin_twofactorauth_secret_key';
	const LAST_STEP = 'user_plugin_twofactorauth_last_step';
	const RECOVERY_CODES = 'user_plugin_twofactorauth_recovery_codes';
	const LIST = '/e107_plugins/twofactorauth/admin_config.php?mode=main&action=list';

	public function withoutTheSettingsLinkEverybodySignsInAsBefore(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$I->haveMember('bob', 'bob');
		$this->dropField($I, self::SETTINGS_LINK);

		$this->seeThatPasswordIsEnough($I, 'bob');
		$this->switchOn($I, 'bob');
		$this->seeThatACodeIsNeeded($I, $alice['key']);
	}

	public function withoutTheFieldForUsedCodesACodeIsStillNeeded(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->dropField($I, self::LAST_STEP);

		$this->seeThatACodeIsNeeded($I, $alice['key']);
	}

	public function withoutTheFieldForRecoveryCodesThePagesDoNotOfferThem(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->dropField($I, self::RECOVERY_CODES);

		$this->submitLoginForm($I, 'alice');
		$I->dontSeeElement('a[href*="recovery"]');
		$this->enterCode($I, $this->codeFor($alice['key']), 'enter-totp-login');
		$I->seeSignedInAs('alice');

		$I->amOnPage(self::SETUP);
		$this->enterCode($I, $this->codeFor($alice['key']), 'enter-totp-disable');
		$I->dontSee('Unknown issue occurred');

		$this->switchOn($I, 'alice');
		$I->dontSee('Unknown issue occurred');
		$I->dontSee('There was an error');
	}

	public function withoutTheFieldForRecoveryCodesTheAdministratorSwitchesOff(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->dropField($I, self::RECOVERY_CODES);
		$I->loginAsDelegatedAdmin('boss', '0');
		$I->amOnPage(self::LIST);
		$I->see('alice');

		$I->sendPostRequest(self::LIST, array('e-token' => $I->grabToken(), 'disable_tfa' => array($alice['id'] => '1')));

		$I->see('has been disabled for User ID '.$alice['id']);
		$this->seeThatPasswordIsEnough($I, 'alice');
	}

	public function withoutAnyFieldEverybodySignsInWithThePassword(AcceptanceTester $I)
	{
		$this->haveMemberWithTwoFactor($I, 'alice');

		foreach (array(self::SECRET, self::SETTINGS_LINK, self::LAST_STEP, self::RECOVERY_CODES) as $field)
		{
			$this->dropField($I, $field);
		}

		$this->seeThatPasswordIsEnough($I, 'alice');
	}

	private function dropField(AcceptanceTester $I, string $field): void
	{
		$db = $I->getDbModule()->_getDbh();
		$db->exec('ALTER TABLE e107_user_extended DROP '.$field);
		$db->prepare('DELETE FROM e107_user_extended_struct WHERE user_extended_struct_name = ?')->execute(array(substr($field, strlen('user_'))));
	}

	private function seeThatPasswordIsEnough(AcceptanceTester $I, string $name): void
	{
		$I->resetAllCookies();
		$this->submitLoginForm($I, $name);
		$I->seeSignedInAs($name);
	}

	private function seeThatACodeIsNeeded(AcceptanceTester $I, string $key): void
	{
		$I->resetAllCookies();
		$this->submitLoginForm($I, 'alice');
		$I->seeElement('input[name=totp]');
		$this->enterCode($I, $this->codeFor($key), 'enter-totp-login');
		$I->seeSignedInAs('alice');
	}
}
