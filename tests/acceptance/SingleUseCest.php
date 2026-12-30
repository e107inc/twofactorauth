<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** A six-digit code that has been used. */
class SingleUseCest extends TwoFactorAuthTest
{
	public function aCodeSignsInOnce(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$code = $this->codeFor($alice['key']);
		$this->submitLoginForm($I, 'alice');
		$this->enterCode($I, $code, 'enter-totp-login');
		$I->seeSignedInAs('alice');

		$I->resetAllCookies();
		$this->submitLoginForm($I, 'alice');
		$this->enterCode($I, $code, 'enter-totp-login');

		$I->see('has already been used');
		$this->enterCode($I, $this->codeFor($alice['key']), 'enter-totp-login');
		$I->seeSignedInAs('alice');
	}
}
