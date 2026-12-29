<?php

namespace E107\Plugins\twofactorauth\Tests\Acceptance;

use AcceptanceTester;
use E107\Plugins\twofactorauth\Tests\TwoFactorAuthTest;

require_once(__DIR__.'/../_support/TwoFactorAuthTest.php');

/** What the running PHP has to say about the plugin's files, its event listener and its pages. */
class NoticesCest extends TwoFactorAuthTest
{
	const PROBE = 'e107_plugins/twofactorauth/notices_probe.php';
	const NOTICE = 'PLUGIN_NOTICE';

	public function _before(AcceptanceTester $I)
	{
		parent::_before($I);

		$guard = \Helper\ProbeGuard::MARKER;
		$notice = self::NOTICE;
		$I->haveProbe(self::PROBE, <<<PHP
<?php
require_once(__DIR__.'/../../class2.php');
{$guard}
set_error_handler(function(\$level, \$message, \$file, \$line)
{
	if(dirname(\$file) === __DIR__) { echo '{$notice} '.basename(\$file).':'.\$line.' '.\$message; }
	return true;
}, E_ALL);
require_once(__DIR__.'/e_event.php');
\$listener = new twofactorauth_event();
echo 'listener started';
if(isset(\$_GET['page'])) { require(__DIR__.'/'.basename(\$_GET['page']).'.php'); }
PHP
		);
	}

	public function everyFileCompiles(AcceptanceTester $I)
	{
		foreach (glob(dirname(__DIR__, 2).'/*.php') as $file)
		{
			$said = array();
			exec(escapeshellarg(PHP_BINARY).' -d error_reporting=-1 -d display_errors=1 -d log_errors=0 -l '.escapeshellarg($file).' 2>&1', $said);
			$I->assertSame('No syntax errors detected in '.$file, trim(implode("\n", $said)));
		}
	}

	public function theEventListenerStarts(AcceptanceTester $I)
	{
		$I->amOnProbe();
		$I->seeInSource('listener started');
		$I->dontSeeInSource(self::NOTICE);
	}

	public function thePagesRun(AcceptanceTester $I)
	{
		$this->haveMemberWithTwoFactor($I, 'alice');
		$this->submitLoginForm($I, 'alice');

		foreach (array('verify' => 'totp', 'recovery' => 'recovery-code') as $page => $field)
		{
			$I->amOnProbe('page='.$page);
			$I->seeElement('input[name='.$field.']');
			$I->dontSeeInSource(self::NOTICE);
		}
	}
}
