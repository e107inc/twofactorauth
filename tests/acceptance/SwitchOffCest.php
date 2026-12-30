<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** The administrator's button for switching two-factor authentication off for a member. */
class SwitchOffCest extends TwoFactorAuthTest
{
	const PAGE = '/e107_plugins/twofactorauth/admin_config.php?mode=main&action=list';

	public function theButtonWorksWithTheMembersNumber(AcceptanceTester $I)
	{
		$I->loginAsDelegatedAdmin('boss', '0');
		$I->amOnPage(self::PAGE);

		$I->sendPostRequest(self::PAGE, array('e-token' => $I->grabToken(), 'disable_tfa' => array('9' => '1')));

		$I->seeInSource('already disabled for User ID 9...');
	}
}
