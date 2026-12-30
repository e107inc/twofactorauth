<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** A member who has lost their authenticator app and wants to switch two-factor authentication off. */
class LostAppCest extends TwoFactorAuthTest
{
	const FIELD = 'input[name=recovery-code]';
	const DISABLED = 'has been succesfully disabled';
	const REFUSED = 'You have not entered a correct recovery code';

	private $alice;

	public function _before(AcceptanceTester $I)
	{
		parent::_before($I);

		$this->alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->submitLoginForm($I, 'alice');
		$this->followLinkAndEnterRecoveryCode($I, $this->alice['recovery'][0]);
		$I->seeSignedInAs('alice');
		$this->haveMailLog($I);
		$I->amOnPage(self::SETUP);
	}

	public function aRecoveryCodeSwitchesItOff(AcceptanceTester $I)
	{
		$this->enterRecoveryCode($I, $this->alice['recovery'][1]);
		$I->see(self::DISABLED);
		$I->seeInDatabase('e107_user_extended', array('user_extended_id' => $this->alice['id'], 'user_plugin_twofactorauth_recovery_codes' => ''));

		$mail = $this->grabMail($I);
		$I->assertStringContainsString('to disable Two Factor Authentication for your account', $mail);
		$I->assertStringNotContainsString('to successfully login', $mail);

		$I->resetAllCookies();
		$this->submitLoginForm($I, 'alice');
		$I->seeSignedInAs('alice');
	}

	public function aUsedRecoveryCodeIsRefusedAndCounted(AcceptanceTester $I)
	{
		$this->enterRecoveryCode($I, $this->alice['recovery'][0]);

		$I->see(self::REFUSED);
		$I->seeElement(self::FIELD);
		$I->seeInDatabase('e107_generic', array('gen_type' => 'tfa_failed_recovery_code', 'gen_user_id' => $this->alice['id']));
		$I->assertStringContainsString('with a wrong recovery code', $this->grabMail($I));
	}

	public function noMailSaysThatItIsOffWhenTheDatabaseRefuses(AcceptanceTester $I)
	{
		$db = $I->getDbModule()->_getDbh();
		$db->exec("CREATE TRIGGER tfa_refuse BEFORE UPDATE ON e107_user_extended FOR EACH ROW
			IF NEW.user_plugin_twofactorauth_secret = '' THEN SIGNAL SQLSTATE '45000'; END IF");

		try
		{
			$this->enterRecoveryCode($I, $this->alice['recovery'][1]);
		}
		finally
		{
			$db->exec("DROP TRIGGER tfa_refuse");
		}

		$I->dontSee(self::DISABLED);
		$I->amOnPage(self::SETUP);
		$I->seeElement('button[name=enter-totp-disable]');
		$I->assertStringNotContainsString('to disable Two Factor Authentication', $this->grabMail($I));
	}

	public function theSiteCanLeaveItToAnAdministrator(AcceptanceTester $I)
	{
		foreach (array('tfa_recoverycodesdisable', 'tfa_recoverycodes') as $pref)
		{
			$I->havePluginPrefUntilAfter('twofactorauth', $pref, 0);
			$I->amOnPage(self::SETUP);
			$I->dontSeeElement(self::FIELD);
			$I->see('please contact the website administrator', 'p.font-italic');

			$I->sendPostRequest(self::SETUP, array(
				'recovery-code'       => $this->alice['recovery'][1],
				'enter-recovery-code' => '1',
				'e-token'             => $I->grabToken(),
			));
			$I->havePluginPrefUntilAfter('twofactorauth', $pref, 1);
		}

		$I->amOnPage(self::SETUP);
		$this->enterRecoveryCode($I, $this->alice['recovery'][1]);
		$I->see(self::DISABLED);
	}

	public function aMemberWithoutRecoveryCodesIsNotAskedForOne(AcceptanceTester $I)
	{
		$I->seeElement(self::FIELD);

		foreach (array('', serialize(array())) as $none)
		{
			$I->updateInDatabase('e107_user_extended', array('user_plugin_twofactorauth_recovery_codes' => $none), array('user_extended_id' => $this->alice['id']));
			$I->amOnPage(self::SETUP);
			$I->seeElement('button[name=enter-totp-disable]');
			$I->dontSeeElement(self::FIELD);
		}
	}
}
