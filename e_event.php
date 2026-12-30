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
		$tfa = new tfa_class();
		$this->tfa_class->tfaDebug(__LINE__." ".__FILE__.": Start recovery code notification");

		$userdata = e107::user($data['user_id']); 

		//$message = print_a($data, true);
		//$message .= print_a($userdata, true);

		$timestamp = e107::getDate()->convert_date(time(), 'long');

		$message = '';

		// Recovery was valid
		if($data["valid"])
		{
			$this->tfa_class->tfaDebug(__LINE__." ".__FILE__.": Recovery code was valid");

			$subject = LAN_2FA_RECOVERY_CODE_USED_VALID_TITLE;

			$message .= e107::getParser()->lanVars(LAN_2FA_RECOVERY_CODE_USED_VALID_1, array('x' => $timestamp, 'y'=> $data["user_ip"]), true);
			$message .= "<br><br>";
			$message .= e107::getParser()->lanVars(LAN_2FA_RECOVERY_CODE_USED_VALID_2, array('x'=> $data["remaining"]), true);
		}
		// Recovery code was invalid
		else
		{
			$this->tfa_class->tfaDebug(__LINE__." ".__FILE__.": Recovery code was invalid");

			$subject = LAN_2FA_RECOVERY_CODE_USED_INVALID_TITLE; 

			$message .= e107::getParser()->lanVars(LAN_2FA_RECOVERY_CODE_USED_INVALID_1, array('x' => $timestamp, 'y'=> $data["user_ip"]), true);
			$message .= "<br><br>";
			$message .= LAN_2FA_RECOVERY_CODE_USED_INVALID_2;
		}


		$this->send_notification($userdata, $subject, $message);

		$this->tfa_class->tfaDebug(__LINE__." ".__FILE__.": Recovery code notification email sent");
	}

	function wrong_codes($data, $eventname)
	{
		$subject = defset('LAN_2FA_WRONG_CODES_TITLE', "Wrong Two Factor Authentication codes for your account");

		$message = e107::getParser()->lanVars(
			defset('LAN_2FA_WRONG_CODES_1', "Several wrong 6-digit codes have been entered for your account within a day, the last one at [x] from IP address [y]. After too many of them, no codes are accepted for a while."),
			array('x' => e107::getDate()->convert_date(time(), 'long'), 'y' => $data["user_ip"]),
			true
		);
		$message .= "<br><br>";
		$message .= defset('LAN_2FA_WRONG_CODES_2', "If this was not you, somebody else may know your password. Please change it as soon as possible.");

		$this->send_notification(e107::user($data['user_id']), $subject, $message);
	}

	private function send_notification($userdata, $subject, $message)
	{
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