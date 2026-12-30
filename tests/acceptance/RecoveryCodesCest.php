<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** A site whose administrator has switched recovery codes off, and members who have none. */
class RecoveryCodesCest extends TwoFactorAuthTest
{
	const NONE_YET = 'There are no recovery codes set yet';

	public function theCodePageOffersRecoveryCodesOnlyWhereTheyAreOn(AcceptanceTester $I)
	{
		$this->haveMemberWithTwoFactor($I, 'alice');

		foreach (array(1 => 'seeElement', 0 => 'dontSeeElement') as $on => $expect)
		{
			$I->havePluginPrefUntilAfter('twofactorauth', 'tfa_recoverycodes', $on);
			$I->resetAllCookies();
			$this->submitLoginForm($I, 'alice');
			$I->seeElement('input[name=totp]');
			$I->$expect('a[href*=recovery]');
			$I->see('please contact the website administrator', 'p.font-italic');
		}
	}

	public function aCodeMayBePastedWithSpacesAroundIt(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->submitLoginForm($I, 'alice');
		$this->followLinkAndEnterRecoveryCode($I, ' '.$alice['recovery'][0].' ');
		$I->seeSignedInAs('alice');

		$I->amOnPage(self::SETUP);
		$this->enterRecoveryCode($I, ' '.$alice['recovery'][1].' ');
		$I->see('has been succesfully disabled');
	}

	public function theRecoveryPageIsClosedWhereTheyAreOff(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$I->havePluginPrefUntilAfter('twofactorauth', 'tfa_recoverycodes', 0);
		$I->resetAllCookies();
		$this->submitLoginForm($I, 'alice');

		$I->sendPostRequest('/e107_plugins/twofactorauth/recovery.php', array(
			'recovery-code'       => $alice['recovery'][0],
			'enter-recovery-code' => '1',
			'e-token'             => $I->grabToken(),
		));

		$I->amOnPage('/e107_plugins/twofactorauth/verify.php');
		$I->seeElement('button[name=enter-totp-login]');
	}

	public function theSettingsPageMissesRecoveryCodesOnlyWhereTheyAreOn(AcceptanceTester $I)
	{
		$this->haveMemberWithoutRecoveryCodes($I, 'alice');

		$I->amOnPage('/usersettings.php');
		$I->see('Disable Two', '.tab-content');
		$I->dontSee(self::NONE_YET, '.tab-content');

		$I->havePluginPrefUntilAfter('twofactorauth', 'tfa_recoverycodes', 1);
		$I->amOnPage('/usersettings.php');
		$I->see(self::NONE_YET, '.tab-content');
	}

	public function aMemberWithoutRecoveryCodesSwitchesOffASecondTime(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithoutRecoveryCodes($I, 'alice');

		$I->amOnPage(self::SETUP);
		$this->enterCode($I, $this->codeFor($alice['key']), 'enter-totp-disable');

		$I->see('has been succesfully disabled');
		$I->dontSee('Unknown issue occurred');
	}

	public function anAdministratorSwitchesOffForAMemberWithoutRecoveryCodes(AcceptanceTester $I)
	{
		$I->havePluginPrefUntilAfter('twofactorauth', 'tfa_recoverycodes', 0);
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->switchOffAsAdministrator($I, $alice['id']);

		$I->loginAsMember('alice', 'alice');
		$this->switchOn($I, 'alice');
		$this->switchOffAsAdministrator($I, $alice['id']);
	}

	private function switchOffAsAdministrator(AcceptanceTester $I, int $member): void
	{
		$button = '[name="disable_tfa['.$member.']"]';

		$I->resetAllCookies();
		$I->loginAsAdmin();
		$I->amOnPage('/e107_plugins/twofactorauth/admin_config.php');
		$I->click($button);

		$I->seeElement('.alert-success');
		$I->dontSeeElement('.alert-danger');
		$I->dontSeeElement($button);
	}

	/** A member of a site without recovery codes, signed in, who has switched two-factor authentication on, off and on again. */
	private function haveMemberWithoutRecoveryCodes(AcceptanceTester $I, string $name): array
	{
		$I->havePluginPrefUntilAfter('twofactorauth', 'tfa_recoverycodes', 0);
		$member = $this->haveMemberWithTwoFactor($I, $name);
		$I->assertSame(array(), $member['recovery']);

		$this->submitLoginForm($I, $name);
		$this->enterCode($I, $this->codeFor($member['key']), 'enter-totp-login');
		$I->amOnPage(self::SETUP);
		$this->enterCode($I, $this->codeFor($member['key']), 'enter-totp-disable');
		$I->see('has been succesfully disabled');

		return array('key' => $this->switchOn($I, $name)) + $member;
	}
}
