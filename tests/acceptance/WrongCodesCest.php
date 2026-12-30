<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** How many six-digit codes an account takes before it takes none for a while. */
class WrongCodesCest extends TwoFactorAuthTest
{
	const WRONG = 'abcdef';

	public function theSixthCodeIsRefusedAlthoughItIsRight(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->enterFiveWrongCodes($I);

		$I->resetAllCookies();
		$this->submitLoginForm($I, 'alice');
		$this->enterCode($I, $this->codeFor($alice['key']), 'enter-totp-login');

		$I->see('Too many wrong codes');
		$I->seeElement('input[name=totp]');
	}

	public function aRecoveryCodeStillSignsIn(AcceptanceTester $I)
	{
		$alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->enterFiveWrongCodes($I);

		$I->click('here', 'p.font-italic');
		$I->fillField('recovery-code', $alice['recovery'][0]);
		$I->click('button[name=enter-recovery-code]');

		$I->seeSignedInAs('alice');
	}

	private function enterFiveWrongCodes(AcceptanceTester $I): void
	{
		$this->submitLoginForm($I, 'alice');

		for ($i = 0; $i < 5; $i++)
		{
			$this->enterCode($I, self::WRONG, 'enter-totp-login');
			$I->see('The 6-digit code you entered is incorrect');
		}
	}
}
