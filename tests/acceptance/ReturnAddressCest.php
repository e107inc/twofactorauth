<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** The page a member lands on after the code. */
class ReturnAddressCest extends TwoFactorAuthTest
{
	const VERIFY = '/e107_plugins/twofactorauth/verify.php';

	public function aMemberReturnsToThePageTheySignedInOn(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');

		foreach (array('/news.php?default.0' => '/news.php?default.0', '/news.php?a=%2Fb' => '/news.php') as $from => $to)
		{
			$I->resetAllCookies();
			$I->amOnPage('/login.php');
			$I->sendPostRequest($from, array('username' => 'alice', 'userpass' => 'alice', 'userlogin' => 'Sign In', 'e-token' => $I->grabToken()));
			$I->amOnPage(self::VERIFY);
			$this->enterCode($I, $this->codeFor($alice['key']), 'enter-totp-login');

			$I->seeCurrentSiteUrlEquals($to);
		}
	}
}
