<?php
/*
 * TwoFactorAuth
 *
 * Copyright (C) 2021-2022 e107 Inc. (https://www.e107.org)
 * Released under the terms and conditions of the
 * GNU General Public License (http://www.gnu.org/licenses/gpl.txt)
 *
 */

if (!defined('e107_INIT')) { exit; }

require_once(e_PLUGIN."twofactorauth/twofactorauth_class.php");

class twofactorauth_event 
{
	public $tfa_class;

	function __construct()
	{
		$this->tfa_class = new tfa_class();
	}

	function config()
	{
		$event = array();

		// User login
		$event[] = array(
			'name'		=> "user_validlogin", 
			'function'	=> "init_tfa",
		);

		// User has submitted Forgotten Password form
		$event[] = array(
			'name'		=> "user_fpw_request", 
			'function'	=> "init_tfa",
		);

		// User has submitted an recovery code (either valid or invalid)
		$event[] = array(
			'name'		=> "twofactorauth_recovery_code_used", 
			'function'	=> "recovery_code_used",
		);

		// Several wrong six-digit codes have been entered for an account
		$event[] = array(
			'name'		=> "twofactorauth_wrong_codes", 
			'function'	=> "wrong_codes",
		);

		// User is about to save their settings
		$event[] = array(
			'name'		=> "preuserset",
			'function'	=> "check_form",
		);

		// Visitor is about to sign up
		$event[] = array(
			'name'		=> "usersup_veri",
			'function'	=> "check_form",
		);

		return $event;
	}

	
	/** Ends the request when a form brings a value for {@see tfa_secret::OLD_FIELD}: two-factor authentication is switched on and off on the setup page. */
	function check_form($data)
	{
		if(isset($data['ue'][tfa_secret::OLD_FIELD]))
		{
			exit(defset('LAN_2FA_NOT_IN_SETTINGS', "Two Factor Authentication can only be switched on and off on its own page."));
		}
	}

	/** @return bool true when core has to stop the sign-in */
	function init_tfa($data, $eventname) 
	{	
		try
		{
			$this->tfa_class->tfaDebug(__LINE__." ".__FILE__.": Eventname: ".$eventname);

			// Check to see if Two Factor Authentication is active for all users
			if(e107::isInstalled('twofactorauth') && e107::getPlugPref('twofactorauth', 'tfa_active', 1))
			{
				$this->tfa_class->tfaDebug(__LINE__." ".__FILE__.": Start Initialising TFA code.");

				return $this->tfa_class->init($data, $eventname);
			}
		}
		catch(\Throwable $e)
		{
			error_log('TwoFactorAuth: '.$e->getMessage());

			return $this->refuse();
		}

		return false;
	}

	private function refuse()
	{
		try
		{
			return $this->tfa_class->refuse();
		}
		catch(\Throwable $e)
		{
			exit($this->tfa_class->getFailedMessage());
		}
	}

	function recovery_code_used($data, $eventname)
	{
		$this->tfa_class->tfaDebug(__LINE__." ".__FILE__.": Start recovery code notification. The code was ".($data["valid"] ? "valid" : "invalid"));

		$isDisabling = isset($data["action"]) && $data["action"] === 'disable';

		if($data["valid"] && $isDisabling)
		{
			$this->send_notification($data,
				defset('LAN_2FA_RECOVERY_CODE_DISABLE_VALID_TITLE', "Two Factor Authentication disabled with a recovery code"),
				defset('LAN_2FA_RECOVERY_CODE_DISABLE_VALID_1', "One of your recovery codes was just used (at [x], from IP address [y]) to disable Two Factor Authentication for your account. Your password alone is now enough to sign in, and your other recovery codes no longer work."),
				defset('LAN_2FA_RECOVERY_CODE_DISABLE_VALID_2', "If this was not you, somebody else is using your account: change your password and contact the website administrator immediately! If this was you, you can enable Two Factor Authentication again in your settings, and you will get new recovery codes.")
			);
		}
		elseif($data["valid"])
		{
			$this->send_notification($data,
				LAN_2FA_RECOVERY_CODE_USED_VALID_TITLE,
				LAN_2FA_RECOVERY_CODE_USED_VALID_1,
				e107::getParser()->lanVars(LAN_2FA_RECOVERY_CODE_USED_VALID_2, array('x'=> $data["remaining"]), true)
			);
		}
		elseif($isDisabling)
		{
			$this->send_notification($data,
				LAN_2FA_RECOVERY_CODE_USED_INVALID_TITLE,
				defset('LAN_2FA_RECOVERY_CODE_DISABLE_INVALID_1', "Somebody who is signed in to your account just tried (at [x]) to disable Two Factor Authentication with a wrong recovery code. Their IP address ([y]) will be banned automatically should the attempts continue."),
				defset('LAN_2FA_RECOVERY_CODE_DISABLE_INVALID_2', "If this was not you, somebody else is using your account: change your password and contact the website administrator immediately! If this was you, you can ignore this email.")
			);
		}
		else
		{
			$this->send_notification($data,
				LAN_2FA_RECOVERY_CODE_USED_INVALID_TITLE,
				LAN_2FA_RECOVERY_CODE_USED_INVALID_1,
				LAN_2FA_RECOVERY_CODE_USED_INVALID_2
			);
		}

		$this->tfa_class->tfaDebug(__LINE__." ".__FILE__.": Recovery code notification email sent");
	}

	function wrong_codes($data, $eventname)
	{
		$this->send_notification($data,
			defset('LAN_2FA_WRONG_CODES_TITLE', "Wrong Two Factor Authentication codes for your account"),
			defset('LAN_2FA_WRONG_CODES_1', "Several wrong 6-digit codes have been entered for your account within a day, the last one at [x] from IP address [y]. After too many of them, no codes are accepted for a while."),
			defset('LAN_2FA_WRONG_CODES_2', "If this was not you, somebody else may know your password. Please change it as soon as possible.")
		);
	}

	/** @param string $event what happened, with [x] for the time and [y] for the address */
	private function send_notification($data, $subject, $event, $advice)
	{
		$userdata = e107::user($data['user_id']);
		$time = e107::getDate()->convert_date(time(), 'long');
		$message = e107::getParser()->lanVars($event, array('x' => $time, 'y' => $data["user_ip"]), true)."<br><br>".$advice;

		$eml = array(
			'subject' 		=> $subject,
			'sender_name'	=> SITENAME,
			'html'			=> true,
			'template'		=> 'default',
			'body'			=> $message
		);

		e107::getEmail()->sendEmail($userdata["user_email"], $userdata["user_name"], $eml);
	}
} 