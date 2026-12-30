<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** The switches in the plugin's preferences. */
class PreferencesCest extends TwoFactorAuthTest
{
	const PREFS = '/e107_plugins/twofactorauth/admin_config.php?mode=main&action=prefs';
	const FORM = '#plugin-twofactorauth-form';

	public function theAdministratorSwitchesItOffForTheSite(AcceptanceTester $I)
	{
		$this->haveMemberWithTwoFactor($I, 'alice');
		$I->loginAsDelegatedAdmin('boss', '0');
		$I->amOnPage(self::PREFS);

		$I->submitForm(self::FORM, array('tfa_active' => '0'), 'etrigger_save');

		$I->resetAllCookies();
		$this->submitLoginForm($I, 'alice');
		$I->seeSignedInAs('alice');
	}

	public function withoutPreferencesEverythingIsSwitchedOn(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$I->getDbModule()->_getDbh()->exec("DELETE FROM e107_core WHERE e107_name = 'plugin_twofactorauth'");
		$I->removeAppPath('e107_system/'.\Helper\Acceptance::INSTALL_SITE_PATH.'/cache/content/S_Config_plugin_twofactorauth.cache.php');

		$this->submitLoginForm($I, 'alice');
		$I->seeElement('a[href*="recovery"]');
		$this->enterCode($I, $this->codeFor($alice['key']), 'enter-totp-login');
		$I->seeSignedInAs('alice');
		$I->amOnPage(self::SETUP);
		$I->seeElement('input[name=recovery-code]');

		$I->resetAllCookies();
		$I->loginAsDelegatedAdmin('boss', '0');
		$I->amOnPage(self::PREFS);
		$I->seeInFormFields(self::FORM, array('tfa_active' => '1', 'tfa_recoverycodes' => '1', 'tfa_recoverycodesdisable' => '1', 'tfa_recoverycodesattempts' => '3'));

		$I->submitForm(self::FORM, array('tfa_active' => '0', 'tfa_recoverycodesdisable' => '0'), 'etrigger_save');
		$I->seeInFormFields(self::FORM, array('tfa_active' => '0', 'tfa_recoverycodes' => '1', 'tfa_recoverycodesdisable' => '0', 'tfa_recoverycodesattempts' => '3'));
	}

	public function aPluginThatIsNotInstalledAsksForNoCode(AcceptanceTester $I)
	{
		$this->haveMemberWithTwoFactor($I, 'alice');
		$I->haveSitePrefUntilAfter('plug_installed/twofactorauth', null);

		$this->submitLoginForm($I, 'alice');
		$I->seeSignedInAs('alice');
	}
}
