<?php
/*
 * TwoFactorAuth
 *
 * Copyright (C) 2021-2022 e107 Inc. (https://www.e107.org)
 * Released under the terms and conditions of the
 * GNU General Public License (http://www.gnu.org/licenses/gpl.txt)
 *
 */

if(!defined('e107_INIT'))
{
	require_once(__DIR__.'/../../class2.php');
}

// Make this page inaccessible when plugin is not installed. 
if (!e107::isInstalled('twofactorauth'))
{
	e107::redirect();
	exit;
}

// Only show this page when user is logged in already . 
if(!USER) 
{
	e107::redirect();
}

// Load required files (TwoFactorAuth Library and twofactorauth class)
e107_require_once(e_PLUGIN.'twofactorauth/vendor/autoload.php');
use \RobThree\Auth\TwoFactorAuth;
use \RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;

$tfa_library = new TwoFactorAuth(new EndroidQrCodeProvider());


require_once(e_PLUGIN."twofactorauth/twofactorauth_class.php");
$tfa_class = new tfa_class();

// Load LAN files
e107::lan('twofactorauth', false, true);
$caption = LAN_2FA_TITLE." - ".LAN_SETTINGS; 
e107::title($caption);

require_once(HEADERF);

$text = "";
$usersettings_url = e107::getUrl()->create('user/myprofile/edit', array('id' => USERID));

// Check if 2FA is already enabled for current user
$tfaActivated = $tfa_class->tfaActivated(USERID) ? true : false; 

if(!$tfaActivated)
{
	$setup_session = e107::getSession('2fa_setup');
	$setup_user = 'user_'.USERID;

	if(!isset($_POST['enter-totp-enable']) || !$setup_session->has($setup_user))
	{
		$setup_session->set($setup_user, $tfa_library->createSecret());
	}

	$secret_key = $setup_session->get($setup_user);
}

// Setting up 2FA
if(!$tfaActivated && isset($_POST['enter-totp-enable']))
{
	$totp = isset($_POST['totp']) ? trim((string) $_POST['totp']) : '';

	$text = '';

	if($tfa_class->enableWithPassword(USERID, $secret_key, $totp, isset($_POST['currentpassword']) ? (string) $_POST['currentpassword'] : ''))
	{
		$setup_session->clear($setup_user);

		e107::getMessage()->addSuccess(e107::getParser()->toHTML(LAN_2FA_ENABLED, true));

		// Check if Recovery Codes functionality is enabled, and if yes, generate new recovery codes
		if($tfa_class->usesRecoveryCodes())
		{
			if($recovery_codes = $tfa_class->generateRecoveryCodes(USERID))
			{
				// TODO Let user download a txt file with the codes 
				// TODO allow some templating? 
				$recovery_codes1 = array_slice($recovery_codes, 0, 5);
				$recovery_codes2 = array_slice($recovery_codes, 5);

				$recovery_codes1 = implode("<br>", $recovery_codes1);
				$recovery_codes2 = implode("<br>", $recovery_codes2);


				$text .= "<p><strong>".LAN_2FA_RECOVERYCODES_GENERATED."</strong></p>";

				$text .= '<div class="row justify-content-center">';
				$text .= '	<div class="col col-md-6 text-center">
						      '.$recovery_codes1.'
						      <br>
						    </div>
					 	';
				$text .= '	<div class="col col-md-6 text-center">
								'.$recovery_codes2.'
							</div>
					 	';
				$text .= '</div>'; 
				$text .= "<br>";
			}
			else
			{
				e107::getMessage()->addError(e107::getParser()->toHTML(LAN_2FA_RECOVERYCODES_GENERATED_ERROR, true));
			}
		}

		$text .= "<a class='btn btn-primary' href='".$usersettings_url."'>".LAN_2FA_RETURN_USERSETTINGS."</a>.";

		e107::getRender()->tablerender($caption, e107::getMessage()->render().$text);
		require_once(FOOTERF);
		exit;  
	}
}

if($tfaActivated && (isset($_POST['enter-totp-disable']) || isset($_POST['enter-recovery-code'])))
{
	$totp = isset($_POST['totp']) ? trim((string) $_POST['totp']) : '';
	$recovery_code = isset($_POST['recovery-code']) ? (string) $_POST['recovery-code'] : '';

	// Start disabling TFA process
	if(isset($_POST['enter-recovery-code']) ? $tfa_class->disableWithRecoveryCode(USERID, $recovery_code) : $tfa_class->processDisable(USERID, $totp))
	{
		e107::getMessage()->addSuccess(e107::getParser()->toHTML(LAN_2FA_DISABLED, true));
		
		$text = "<a class='btn btn-primary' href='".$usersettings_url."'>".LAN_2FA_RETURN_USERSETTINGS."</a>.";

		e107::getRender()->tablerender($caption, e107::getMessage()->render().$text);
		require_once(FOOTERF);
		exit;  
	}
}


// 2FA not setup yet, show instructions 
if(!$tfaActivated)
{
	// Setup label - defaults to SITENAME
	$label = e107::getPlugPref('twofactorauth', 'tfa_label');

	if(empty($label))
	{
		$label = SITENAME;
	}

	$instructions1 = str_replace(
		array("[", "]"), 
		array("<strong><a href='https://github.com/e107inc/twofactorauth#recommended-authenticator-applications' target='_blank'>", "</a></strong>"), 
		LAN_2FA_ENABLE_INSTRUCTIONS1
	);
	
	e107::getMessage()->addInfo($instructions1);

	$text .= '<div class="d-flex justify-content-center"><img class="center-block" src="' . $tfa_library->getQRCodeImageAsDataUri($label, $secret_key) . '"></div><br>';
	$text .= '<p class="text-center font-italic">'.chunk_split($secret_key, 4, ' ').'</p>';
	$text .= '<p>'.LAN_2FA_ENABLE_INSTRUCTIONS2.'</p>';
	$text .= '<p>'.defset('LAN_2FA_ENABLE_QR_HINT', "If this isn't the QR code you scanned, delete the entry in your app and scan this one.").'</p>';

	$text .= $tfa_class->showTotpInputForm('enable'); 

	// TEMP FOR DEV PURPOSES
	// $correct_totp 	= $tfa_library->getCode($secret_key);
	// $text 			.= $correct_totp; 

}
// 2FA is already activated, show option(s) to disable. 
else
{
	e107::getMessage()->addInfo(e107::getParser()->toHTML(LAN_2FA_DISABLE_INSTRUCTIONS, true));
	$text .= $tfa_class->showTotpInputForm('disable'); 

	if($tfa_class->canDisableWithRecoveryCode(USERID))
	{
		$text .= '<br><p>'.defset('LAN_2FA_DISABLE_RECOVERYCODE', "If you have lost your authenticator app, enter one of your recovery codes instead. If that does not work, please contact the website administrator.").'</p>';
		$text .= $tfa_class->showRecoveryCodeInputForm('disable');
	}
	else
	{
		$text .= '<br><p class="font-italic">'.defset('LAN_2FA_FALLBACK_CONTACT').'</p>';
	}
}

// Let's render and show it all!
e107::getRender()->tablerender($caption, e107::getMessage()->render().$text);
require_once(FOOTERF);
exit;