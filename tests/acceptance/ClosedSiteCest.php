<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** Signing in with two-factor authentication while the site is closed to guests, and what stays the same while it is open. */
class ClosedSiteCest extends TwoFactorAuthTest
{
	const VERIFY = '/e107_plugins/twofactorauth/verify.php';
	const RECOVERY = '/e107_plugins/twofactorauth/recovery.php';
	const ADMINS_ONLY = 254;

	public function anAdministratorSignsInDuringMaintenance(AcceptanceTester $I)
	{
		$boss = $this->haveAnAdministratorAtTheCodePageDuringMaintenance($I);

		$this->enterCode($I, $this->codeFor($boss['key']), 'enter-totp-login');

		$this->seeTheAdminArea($I);
	}

	public function anAdministratorUsesARecoveryCodeDuringMaintenance(AcceptanceTester $I)
	{
		$boss = $this->haveAnAdministratorAtTheCodePageDuringMaintenance($I);

		$this->enterRecoveryCode($I, $boss['recovery'][0]);

		$this->seeTheAdminArea($I);
	}

	public function aMemberSignsInOnAMembersOnlySite(AcceptanceTester $I)
	{
		$alice = $this->haveAMemberAtTheCodePageOfAMembersOnlySite($I);

		$this->enterCode($I, $this->codeFor($alice['key']), 'enter-totp-login');

		$I->seeSignedInAs('alice');
	}

	public function aMemberUsesARecoveryCodeOnAMembersOnlySite(AcceptanceTester $I)
	{
		$alice = $this->haveAMemberAtTheCodePageOfAMembersOnlySite($I);

		$this->enterRecoveryCode($I, $alice['recovery'][0]);

		$I->seeSignedInAs('alice');
	}

	public function aVisitorWhoGaveNoPasswordStaysOutside(AcceptanceTester $I)
	{
		foreach (array('maintainance_flag' => '/sitedown.php', 'membersonly_enabled' => '/login.php') as $mode => $outside)
		{
			$this->closeTheSite($I, $mode);

			foreach (array(self::VERIFY, self::RECOVERY) as $page)
			{
				$I->amOnPage($page);
				$I->seeCurrentSiteUrlEquals($outside);
			}

			$I->haveSitePref($mode, 0);
		}
	}

	public function theSitesMenusStayAwayWhileItIsClosed(AcceptanceTester $I)
	{
		$this->haveMemberWithTwoFactor($I, 'alice');
		$this->submitLoginForm($I, 'alice');

		foreach (array('maintainance_flag', 'membersonly_enabled') as $mode)
		{
			$this->closeTheSite($I, $mode);

			foreach (array(self::VERIFY => 'totp', self::RECOVERY => 'recovery-code') as $page => $field)
			{
				$I->amOnPage($page);
				$I->seeElement('input[name='.$field.']');
				$I->dontSeeElement('.navbar');
			}

			$I->haveSitePref($mode, 0);
		}
	}

	public function anOpenSiteKeepsItsMenusAndShortAddresses(AcceptanceTester $I)
	{
		$I->haveSitePrefUntilAfter('e_url_list', array('twofactorauth' => 'twofactorauth'));
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');

		$this->submitLoginForm($I, 'alice');
		$I->seeCurrentSiteUrlEquals('/tfa/verify');
		$I->seeElement('.navbar');

		$I->click('here', 'p.font-italic');
		$I->seeCurrentSiteUrlEquals('/tfa/recovery');
		$I->seeElement('.navbar');
		$I->fillField('recovery-code', $alice['recovery'][0]);
		$I->click('button[name=enter-recovery-code]');
		$I->seeSignedInAs('alice');
	}

	private function haveAnAdministratorAtTheCodePageDuringMaintenance(AcceptanceTester $I): array
	{
		$boss = $this->haveMemberWithTwoFactor($I, 'boss', array('user_admin' => 1, 'user_perms' => '0'));
		$this->closeTheSite($I, 'maintainance_flag');
		$I->expectOutboundRequest('e107.org');
		$I->amOnPage('/e107_admin/admin.php');
		$I->submitAdminLoginForm('boss', 'boss');

		return $boss;
	}

	private function haveAMemberAtTheCodePageOfAMembersOnlySite(AcceptanceTester $I): array
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->closeTheSite($I, 'membersonly_enabled');
		$this->submitLoginForm($I, 'alice');

		return $alice;
	}

	private function closeTheSite(AcceptanceTester $I, string $mode): void
	{
		$I->haveSitePrefUntilAfter($mode, $mode === 'maintainance_flag' ? self::ADMINS_ONLY : 1);
	}

	private function seeTheAdminArea(AcceptanceTester $I): void
	{
		$I->amOnPage('/e107_admin/admin.php');
		$I->dontSeeElement('input[name=authpass]');
		$I->see('boss');
	}

	private function submitLoginForm(AcceptanceTester $I, string $name): void
	{
		$I->amOnPage('/login.php');
		$I->fillField('username', $name);
		$I->fillField('userpass', $name);
		$I->click('userlogin');
	}

	private function enterRecoveryCode(AcceptanceTester $I, string $code): void
	{
		$I->click('here', 'p.font-italic');
		$I->fillField('recovery-code', $code);
		$I->click('button[name=enter-recovery-code]');
	}
}
