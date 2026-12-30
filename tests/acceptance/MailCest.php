<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** What a member is told by mail about codes given at sign-in. */
class MailCest extends TwoFactorAuthTest
{
	private $alice;

	public function _before(AcceptanceTester $I)
	{
		parent::_before($I);

		$this->alice = $this->haveMemberWithTwoFactor($I, 'alice');
		$this->haveMailLog($I);
		$this->submitLoginForm($I, 'alice');
	}

	public function aRecoveryCode(AcceptanceTester $I)
	{
		$this->followLinkAndEnterRecoveryCode($I, $this->alice['recovery'][0]);

		$mail = $this->grabMail($I);
		$I->assertStringContainsString('to successfully login to your account', $mail);
		$I->assertStringContainsString('You have 9 recovery codes remaining', $mail);
	}

	public function aWrongRecoveryCode(AcceptanceTester $I)
	{
		$this->followLinkAndEnterRecoveryCode($I, 'AAAA-BBBB-CCCC-DDDD');

		$mail = $this->grabMail($I);
		$I->assertStringContainsString('Someone just tried to login to your account', $mail);
		$I->assertStringContainsString('There is no action needed on your part', $mail);
	}

	public function severalWrongSixDigitCodes(AcceptanceTester $I)
	{
		for ($i = 1; $i <= 4; $i++)
		{
			$this->enterCode($I, 'abcdef', 'enter-totp-login');
		}

		$I->assertStringNotContainsString('Several wrong 6-digit codes', $this->grabMail($I));
		$I->amOnPage('/e107_plugins/twofactorauth/verify.php');
		$this->enterCode($I, 'abcdef', 'enter-totp-login');

		$mail = $this->grabMail($I);
		$I->assertStringContainsString('Several wrong 6-digit codes have been entered for your account', $mail);
		$I->assertStringContainsString('somebody else may know your password', $mail);
	}
}
