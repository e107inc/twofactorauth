<?php
/*
 * TwoFactorAuth
 *
 * Copyright (C) 2021-2022 e107 Inc. (https://www.e107.org)
 * Released under the terms and conditions of the
 * GNU General Public License (http://www.gnu.org/licenses/gpl.txt)
 *
 */

e107_require_once(e_PLUGIN.'twofactorauth/vendor/autoload.php');
use \RobThree\Auth\TwoFactorAuth;
use \RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;

require_once(__DIR__.'/tfa_secret.php');
require_once(__DIR__.'/tfa_attempts.php');
require_once(__DIR__.'/tfa_pending.php');

class tfa_class
{
	private $secrets;
	private $attempts;
	private $pending;
	private $codeError = '';

	/** @return tfa_secret */
	public function getSecrets()
	{
		if($this->secrets === null)
		{
			$this->secrets = new tfa_secret(e107::getDb('twofactorauth'));
		}

		return $this->secrets;
	}

	/** @return bool whether the site has recovery codes: not switched off in the preferences, and with the field for them in place */
	public function usesRecoveryCodes()
	{
		return e107::getPlugPref('twofactorauth', 'tfa_recoverycodes', 1) && $this->getSecrets()->hasField(tfa_secret::RECOVERY_CODES_FIELD);
	}

	/** @return bool whether the member can switch two-factor authentication off with a recovery code: the site allows it, and they have one left */
	public function canDisableWithRecoveryCode($user_id)
	{
		return e107::getPlugPref('twofactorauth', 'tfa_recoverycodesdisable', 1)
			&& $this->usesRecoveryCodes()
			&& $this->unpackRecoveryCodes(e107::getUserExt()->get($user_id, tfa_secret::RECOVERY_CODES_FIELD));
	}

	private function getAttempts()
	{
		if($this->attempts === null)
		{
			$db = e107::getDb('twofactorauth');
			$db->setLanguage('');

			$this->attempts = new tfa_attempts($db, e107::getIPHandler()->getIP());
		}

		return $this->attempts;
	}

	/** @return tfa_pending */
	public function getPending()
	{
		if($this->pending === null)
		{
			$this->pending = new tfa_pending(e107::getSession('2fa'), e107::getDb());
		}

		return $this->pending;
	}

	/** @return string the page to sign in on again if the visitor's sign-in has expired or failed, otherwise '' */
	public function getRetryPage()
	{
		if(!$this->getPending()->hasFailed() && !$this->getPending()->hasExpired())
		{
			return '';
		}

		return $this->getPending()->getPage() ? $this->getPending()->getPage() : e_LOGIN;
	}

	/** @return string */
	public function getRetryMessage()
	{
		if($this->getPending()->hasFailed())
		{
			return $this->getFailedMessage();
		}

		return defset('LAN_2FA_SIGNIN_EXPIRED', "Your sign-in has expired. Please sign in again.");
	}

	/** @return string */
	public function getFailedMessage()
	{
		return defset('LAN_2FA_SIGNIN_FAILED', "Two Factor Authentication could not check whether your account needs a code, so you have not been signed in. Please try again, or contact the website administrator.");
	}

	/** @return string why the last six-digit code was refused, to show to the visitor */
	public function getCodeError()
	{
		return $this->codeError === '' ? LAN_2FA_INCORRECT_TOTP : $this->codeError;
	}

	// If enabled, write debug messages to debug file 
	public function tfaDebug($message)
	{
		if(e107::getPlugPref('twofactorauth', 'tfa_debug')) 
		{
			e107::getLog()->addDebug($message);
			e107::getLog()->toFile('twofactorauth', 'TwoFactorAuth Debug Information', true);
		}
	}

	// If enabled, log certain events to the Systems Logs. These can be accessed through Admin Area > Tools > System Logs. 
	public function tfaLog($title, $details, $type, $code, $target = LOG_TO_ADMIN, $userData = array())
	{
		/*
		LAN_2FA_*

			TFA_01 - TFA enabled on account by user
			TFA_02 - TFA disabled on account by user
			
			TFA_03 - TFA TOTP correct
			TFA_04 - TFA TOTP invalid

			TFA_05 - TFA recovery code valid
			TFA_06 - TFA recovery code invalid
			TFA_07 - TFA recovery code floodlimit

			TFA_08 - TFA disabled on account by administrator

			TFA_09 - TFA TOTP invalid several times, user notified
			TFA_10 - TFA password invalid while enabling TFA
		*/

		if(e107::getPlugPref('twofactorauth', 'tfa_eventlogging')) 
		{
			e107::getLog()->add($title, $details, $type, $code, $target, $userData);
		}
	}

	/** @return array the account for {@see tfa_class::tfaLog()}, without its last known address: core would log that one instead of the visitor's */
	private function getLogUser($user_id)
	{
		$user = e107::user($user_id);

		return array('user_id' => $user_id, 'user_name' => $user['user_name']);
	}
	
	public function init($data, $eventname)
	{
		$this->tfaDebug(__LINE__." ".__METHOD__.": Init starting");
		$this->tfaDebug(__LINE__." ".__METHOD__.": Event name: ".$eventname);

		// Login - user_validlogin
		if($eventname == 'user_validlogin')
		{
			$user_id = $data; 
		}
		// FPW - user_fpw_request
		else
		{
			// error_log($eventname);
			// error_log(print_r($data, true));
			// return false;
			$user_id = $data["user_id"];
		}

		$this->tfaDebug(__LINE__." ".__METHOD__.": User ID: ".$user_id);

		// Check if 2FA is activated
		if($this->tfaActivated($user_id) == false)
		{
			// 2FA is NOT activated, return false to proceed with core login/fpw process.
			$this->tfaDebug(__LINE__." ".__METHOD__.": TFA is NOT activated for User ID ".$user_id);
			 
			return false; 
		}

		// 2FA is enabled for this user. Continue verification process. Service page to enter TOTP digits, generated by user's authenthicator app.
		$this->tfaDebug(__LINE__." ".__METHOD__.": TFA is activated for User ID ".$user_id);
		$this->tfaDebug(__LINE__." ".__METHOD__.": User will need to enter digits. Redirect to tfa/verify");
		
		// Store some information in a session, so we can retrieve it again later 
		$this->getPending()->start($user_id, $eventname, $this->getLandingPage(e_REQUEST_URL));

		// Redirect to page to enter TOTP 
		return $this->stopOnVerifyPage();
	}

	/** Stop a sign-in and tell the visitor that it has failed. Returns like {@see tfa_class::stopOnVerifyPage()}. */
	public function refuse()
	{
		$this->getPending()->fail($this->getLandingPage(e_REQUEST_URL));

		return $this->stopOnVerifyPage();
	}

	/**
	 * Send the visitor to the page for the code and end the request.
	 *
	 * @return bool true, on the command line only
	 */
	private function stopOnVerifyPage()
	{
		e107::redirect($this->getPageUrl('verify'));

		if(!e107::isCli())
		{
			exit;
		}

		return true;
	}

	/** @return bool whether $url, given without its query, is one of the pages for the codes: they show the site's own sign-in form too */
	private function isCodePage($url)
	{
		$pages = array();

		foreach(array('verify', 'recovery') as $page)
		{
			$pages[] = $this->getPath(e107::url('twofactorauth', $page));
			$pages[] = $this->getPath(e107::url('twofactorauth', $page, array(), array('legacy' => true)));
		}

		return in_array($this->getPath($url), $pages, true);
	}

	private function getPath($url)
	{
		return strtolower(rtrim(rawurldecode((string) parse_url($url, PHP_URL_PATH)), '/'));
	}

	/** @return string $url if core holds it safe to open after a sign-in, otherwise the same page without its query. Core before 2.3.13 can't tell. */
	private function getLandingPage($url)
	{
		$redirect = e107::getRedirect();
		$page = (string) substr($url, 0, strcspn($url, '?'));

		if($this->isCodePage($page))
		{
			return e_LOGIN;
		}

		if(!method_exists($redirect, 'isSafeLanding'))
		{
			return $page;
		}

		foreach(array($url, $page) as $address)
		{
			if($redirect->isSafeLanding($address))
			{
				return $address;
			}
		}

		return SITEURL;
	}

	public function tfaActivated($user_id)
	{		
		$this->tfaDebug(__LINE__." ".__METHOD__.": Checking if TFA is activated for User ID ".$user_id);
		if(!$this->getSecrets()->get($user_id))
		{
			return false;  
		}
		
		return true; 
	}

	/** Whether e107 keeps guests out for now, in maintenance mode or on a members-only site. */
	public function isSiteClosed()
	{
		return e107::getPref('maintainance_flag') || e107::getPref('membersonly_enabled');
	}

	/**
	 * Leave out the site menus on a code page, the way the password reset
	 * page does on a members-only site: e_IFRAME drops the menus, and the
	 * header and footer put a container around the form so it keeps a
	 * margin instead of running to the edges of the window. Call before
	 * HEADERF. Pass true to leave the menus out on an open site as well.
	 */
	public function openWithoutMenus($alsoWhenOpen = false)
	{
		if(!$alsoWhenOpen && !$this->isSiteClosed())
		{
			return;
		}

		if(!defined('e_IFRAME'))
		{
			define('e_IFRAME', true);
		}

		if(!defined('e_IFRAME_HEADER'))
		{
			define('e_IFRAME_HEADER', "<div class='container'>");
		}

		if(!defined('e_IFRAME_FOOTER'))
		{
			define('e_IFRAME_FOOTER', '</div>');
		}
	}

	/** The address of the page `verify` or `recovery` that works for a guest; on a closed site that is the file itself, because index.php turns guests away. */
	public function getPageUrl($page)
	{
		return e107::url('twofactorauth', $page, array(), array('legacy' => $this->isSiteClosed()));
	}

	public function showTotpInputForm($action = 'login', $secret = '')
	{
		$text = '';

		switch($action) 
		{
			case 'login':
				$action = 'submit';
				$button_name = "enter-totp-login";
				break;
			case 'fpw':
				$action = 'submit';
				$button_name = "enter-totp-fpw";
				break;
			case 'enable':
				$action = 'submit';
				$button_name = "enter-totp-enable";
				break; 
			case 'disable':
				$action = 'delete';
				$button_name = "enter-totp-disable"; 
				break; 
			default:
				$action = 'submit';
				$button_name = "enter-totp-login";
				break;
		}

		$form_options = array(
			//"size" 		=> "small", 
			'required' 		=> 1, 
			'placeholder'	=> LAN_2FA_ENTER_TOTP_PLACEHOLDER, 
			'autofocus' 	=> true,
		);

		// Display form to enter TOTP 
		$text .= e107::getForm()->open('enter-totp');
		$text .= e107::getForm()->text("totp", "", 80, $form_options);
		
		if(!empty($secret))
		{
			$text .= e107::getForm()->hidden("secret_key", $secret);
		}
		if($button_name === "enter-totp-enable")
		{
			$text .= "<br><input type='password' class='tbox form-control' name='currentpassword' required='required' autocomplete='current-password' placeholder='".e107::getParser()->toAttribute(defset('LAN_2FA_ENTER_PASSWORD_PLACEHOLDER', "Enter your current password"))."' />";
		}
		$text .= "<br>";
		$text .= e107::getForm()->button($button_name, LAN_VERIFY, $action);
		$text .= e107::getForm()->close(); 

		return $text; 
	}

	private function verifyTotp($user_id, $totp)
	{
		if(!$this->getAttempts()->start($user_id))
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": No tries left for User ID ".$user_id.". The code is not checked.");
			$this->codeError = defset('LAN_2FA_TOO_MANY_CODES', "Too many wrong codes have been entered for this account. Please try again later.");
			return false;
		}

		$tfa_library = new TwoFactorAuth(new EndroidQrCodeProvider());

		// Retrieve secret_key of this user, stored in the database
		$secret_key = $this->getSecrets()->get($user_id);
		
		$this->tfaDebug(__LINE__." ".__METHOD__.": User ID: ".$user_id);
		$this->tfaDebug(__LINE__." ".__METHOD__.": Secret Key: ".$secret_key);
		$this->tfaDebug(__LINE__." ".__METHOD__.": Entered TOTP: ".$totp);
		
		// Check if the entered TOTP is correct. 
		if($tfa_library->verifyCode($secret_key, $totp, 2, null, $step) === true) 
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": The TOTP code that was entered, is correct");
			$this->getAttempts()->withdraw();

			if(!$this->getSecrets()->useStep($user_id, $step))
			{
				$this->tfaDebug(__LINE__." ".__METHOD__.": The TOTP code that was entered, has been used already");
				$this->codeError = defset('LAN_2FA_USED_TOTP', "This 6-digit code has already been used. Please wait until your app shows the next one.");
				return false;
			}

			return true;
		}
		else
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": The TOTP code that was entered, is INCORRECT");

			if($this->getAttempts()->isWarningDue($user_id))
			{
				$this->tfaLog(defset('LAN_2FA_TFA_09', "TFA TOTP invalid several times, user notified"), '', E_LOG_WARNING, "TFA_09", LOG_TO_ADMIN, $this->getLogUser($user_id));
				e107::getEvent()->trigger('twofactorauth_wrong_codes', array(
					'user_id' => $user_id,
					'user_ip' => e107::getIPHandler()->getIP(true),
				));
			}

			return false; 
		}
	}

	/** @param string $action what the code is for, `login` or `disable` */
	public function showRecoveryCodeInputForm($action = 'login')
	{
		$text = '';

		$form_options = array(
			//"size" 		=> "small", 
			'required' 		=> 1, 
			'placeholder'	=> LAN_2FA_ENTER_RECOVERYCODE_PLACEHOLDER, 
			'autofocus' 	=> $action !== 'disable',
		);

		// Display form to enter recovery code
		$text .= e107::getForm()->open('enter-recovery-code');
		$text .= e107::getForm()->text("recovery-code", "", 80, $form_options);
		
		$text .= "<br>";
		$text .= e107::getForm()->button('enter-recovery-code', LAN_VERIFY, $action === 'disable' ? 'delete' : 'submit');
		$text .= e107::getForm()->close(); 

		return $text; 
	}

	/** Sign the member in and send them back to the page they came from. */
	private function finishSignIn($user_id)
	{
		$ulogin = new userlogin();
		$ulogin->validLogin(e107::user($user_id));

		$previous_page = $this->getPending()->getPage();
		$this->getPending()->end();

		$this->tfaDebug(__LINE__." ".__METHOD__.": Redirecting to ".($previous_page ? $previous_page : "homepage"));

		if($previous_page)
		{
			e107::getRedirect()->redirect($previous_page);
		}
		else
		{
			e107::redirect();
		}
	}

	public function processLogin($user_id, $totp)
	{
		$this->tfaDebug(__LINE__." ".__METHOD__.": Start processing login");

		if(!$this->getPending()->isSignInTo($user_id))
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": No sign-in to User ID ".$user_id." is waiting for a code");
			$this->codeError = $this->getRetryMessage();
			return false;
		}

		if($this->verifyTotp($user_id, $totp))
		{
			e107::getLog()->addDebug(__LINE__." ".__METHOD__.": LOGIN - TOTP is correct, continue logging in");
			$this->tfaLog(LAN_2FA_TFA_03, 'Login', E_LOG_INFORMATIVE, "TFA_03", LOG_TO_ADMIN, $this->getLogUser($user_id)); 
			
			$this->finishSignIn($user_id);
		}
		// The entered TOTP is INCORRECT
		else
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": LOGIN - TOTP is incorrect. Return false");
			$this->tfaLog(LAN_2FA_TFA_04, 'Upon login', E_LOG_WARNING, "TFA_04", LOG_TO_ADMIN, $this->getLogUser($user_id)); 

			return false; 
		}
	}

	/** Core's forgotten-password page can't be continued from here yet, so no code is checked. */
	public function processFpw($user_id, $totp)
	{
		$this->tfaDebug(__LINE__." ".__METHOD__.": FPW is not supported. Return false");

		return false; // TODO - hook back into fpw process somehow, just like validLogin();
	}

	/**
	 * Use a recovery code up. The caller reports a right one with {@see tfa_class::reportRecoveryCode()}, once it has done what the code is for.
	 *
	 * @param string $action what the code is for, `login` or `disable`
	 * @return int|false how many codes the member has left, false when this one is refused
	 */
	private function verifyRecoveryCode($user_id, $recovery_code, $action)
	{
		$this->tfaDebug(__LINE__." ".__METHOD__.": Start verifying recovery code");

		$user_ip 		= e107::getIPHandler()->getIP(); 
		$now 			= time(); 
		$timesetback 	= strtotime('-24 hours', $now); 
		
		$fails = e107::getDb()->count("generic", "(*)", "WHERE gen_ip = '{$user_ip}' AND gen_type = 'tfa_failed_recovery_code' AND `gen_datestamp` BETWEEN '{$timesetback}' AND '{$now}'"); 
		$failLimit = e107::getPlugPref('twofactorauth', 'tfa_recoverycodesattempts', 3); 

		$this->tfaDebug(__LINE__." ".__METHOD__.": user_ip: ".$user_ip);
		$this->tfaDebug(__LINE__." ".__METHOD__.": timesetback: ".$timesetback);
		$this->tfaDebug(__LINE__." ".__METHOD__.": fails: ".$fails);
		$this->tfaDebug(__LINE__." ".__METHOD__.": faillimit: ".$failLimit);
		
		if($fails > $failLimit)
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": Flood protection triggered because user has reached the faillimit, banning the IP addres now.");
			$this->tfaLog(LAN_2FA_TFA_07, 'Upon '.$action, E_LOG_WARNING, "TFA_07"); 
			
			$reason	= e107::getParser()->lanVars(LAN_2FA_RECOVERY_CODE_REACHED_FAILLIMIT, $failLimit);

			if(true === e107::getIPHandler()->add_ban(2, $reason, $user_ip, 0))
			{
				$ip = e107::getIPHandler()->ipDecode($user_ip);
				e107::getEvent()->trigger('user_ban_flood', $ip);

				return false; 
			}
			else
			{
				$this->tfaDebug(__LINE__." ".__METHOD__.": ERROR: Flood protection triggered but could not add ban for some reason. Localhost?");
			}
		}

		// Retrieve array from DB and unserialize
		$codes_serialized = e107::getUserExt()->get($user_id, tfa_secret::RECOVERY_CODES_FIELD);
		$codes = $this->unpackRecoveryCodes($codes_serialized);
		$recovery_code = trim($recovery_code);

		// Start looping through
		foreach ($codes as $key => $hash) 
		{
			// Check if OTP is valid
			if(password_verify($recovery_code, $hash)) 
			{
				// Yes, OTP is valid. First let's remove it from the database so it cannot be used again
				$this->tfaDebug(__LINE__." ".__METHOD__.": The entered recovery code is valid. Removing it from the saved recovery codes now.");

				unset($codes[$key]);

				if(!$this->replaceRecoveryCodes($user_id, $codes_serialized, serialize($codes)))
				{
					$this->tfaDebug(__LINE__." ".__METHOD__.": The recovery codes could not be replaced: another request has changed them, or the database gave no answer. Refusing this one.");
					return false;
				}

				$this->tfaLog(LAN_2FA_TFA_05, 'Upon '.$action, E_LOG_INFORMATIVE, "TFA_05"); 

			    return count($codes); 
			} 
			// No, OTP is not valid, check if it it was the last, otherwise restart the loop. 
			else 
			{	
				// Check if it was the last OTP that is stored in the DB. 
				if ($key === array_key_last($codes)) 
				{
		       		// Yes it was the last stored OTP. So this is a definite NO. 
		       		$this->tfaDebug(__LINE__." ".__METHOD__.": The entered recovery code is INVALID. Log it to floodprotection");
					$this->tfaLog(LAN_2FA_TFA_06, 'Upon '.$action, E_LOG_WARNING, "TFA_06");

		   			// Log it for floodprotection
		   			$insert = array(
						'gen_id'    	=> 0,
						'gen_type'  	=> 'tfa_failed_recovery_code',
						'gen_datestamp' => time(),
						'gen_user_id'   => $user_id,
						'gen_ip'        => e107::getIPHandler()->getIP(),
						'gen_intdata'   => 0, 
						'gen_chardata'  => ''
					);

					if(!e107::getDb()->insert('generic', $insert))
					{
						$this->tfaDebug(__LINE__." ".__METHOD__.": Could not insert failed recovery code attempt to generic table in database");
						$this->tfaDebug(e107::getDb()->getLastErrorText());
					}
				
					// Notify user of invalid attempt to use recovery code
					$this->tfaDebug(__LINE__." ".__METHOD__.": Notifying user of invalid attempt to use recovery code");

					$this->reportRecoveryCode($user_id, $action, array('valid' => false));

		       		// Return false message
		       		return false; 
		    	}

		    	// OTP was not the last, there's more to check. Restart loop.  	
			    continue; 
			}   
		}

		return false;
	}

	/** Tell the member, and whoever listens to the event, that a recovery code was given. */
	private function reportRecoveryCode($user_id, $action, $result)
	{
		e107::getEvent()->trigger('twofactorauth_recovery_code_used', array(
			'user_id' => $user_id,
			'user_ip' => e107::getIPHandler()->getIP(true),
			'action'  => $action,
		) + $result);
	}

	/** @return string[] the hashes of the codes a member has left */
	private function unpackRecoveryCodes($serialized)
	{
		$codes = unserialize((string) $serialized, array('allowed_classes' => false));

		return is_array($codes) ? $codes : array();
	}

	/** @return bool false when the member's codes are no longer $before */
	private function replaceRecoveryCodes($user_id, $before, $after)
	{
		return e107::getDb('twofactorauth')->db_Query(array(
			'PREPARE' => "UPDATE `".MPREFIX."user_extended` SET ".tfa_secret::RECOVERY_CODES_FIELD." = :after WHERE user_extended_id = :user_id AND ".tfa_secret::RECOVERY_CODES_FIELD." = :before",
			'EXECUTE' => array('user_id' => (int) $user_id, 'before' => $before, 'after' => $after),
		)) > 0;
	}

	public function processRecoveryCode($user_id, $recovery_code)
	{
		$this->tfaDebug(__LINE__." ".__METHOD__.": Start processing Recovery Code");

		if(!$this->getPending()->isSignInTo($user_id))
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": No sign-in to User ID ".$user_id." is waiting for a code");
			return false;
		}
		
		$remaining = $this->verifyRecoveryCode($user_id, $recovery_code, 'login');

		if($remaining !== false)
		{
			$this->reportRecoveryCode($user_id, 'login', array('valid' => true, 'remaining' => $remaining));
			$this->finishSignIn($user_id);

			$this->tfaDebug(__LINE__." ".__METHOD__.": This should never be reached");
			return false; 
		}
		// The entered recovery code is INCORRECT, return false
		else
		{
			return false; 
		}
	}

	/** @return bool whether two-factor authentication is on now */
	public function enableWithPassword($user_id, $secret_key, $totp, $password)
	{
		return $this->verifyPassword($user_id, $password) && $this->processEnable($user_id, $secret_key, $totp);
	}

	/** @return bool whether this is the account's password. Wrong ones count together with wrong six-digit codes. */
	private function verifyPassword($user_id, $password)
	{
		if(!$this->getAttempts()->start($user_id))
		{
			e107::getMessage()->addError(defset('LAN_2FA_TOO_MANY_PASSWORDS', "Too many wrong passwords or codes have been entered for this account. Please try again later."));
			return false;
		}

		$user = e107::user($user_id);

		if(!$user || e107::getUserSession()->CheckPassword($password, $user['user_loginname'], $user['user_password']) === PASSWORD_INVALID)
		{
			$this->tfaLog(defset('LAN_2FA_TFA_10', "TFA Password invalid"), 'Enabling TFA', E_LOG_WARNING, "TFA_10", LOG_TO_ADMIN, $this->getLogUser($user_id));
			e107::getMessage()->addError(defset('LAN_2FA_INCORRECT_PASSWORD', "The password is incorrect. If you sign in through another service, you need a password for this website first: sign out and use the link for a forgotten password, or ask an administrator to set one. A main administrator sets one in the administration area instead."));
			return false;
		}

		$this->getAttempts()->withdraw();

		return true;
	}

	public function processEnable($user_id, $secret_key, $totp)
	{
		$this->tfaDebug(__LINE__." ".__METHOD__.": Start processing enabling TFA");

		$tfa_library = new TwoFactorAuth(new EndroidQrCodeProvider());

		// Verify code
		if($tfa_library->verifyCode($secret_key, $totp, 2, null, $step) === false) 
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": Entered TOTP is incorrect: ".$totp);
			$this->tfaDebug(__LINE__." ".__METHOD__.": Secret Key: ".$secret_key);
			$this->tfaLog(LAN_2FA_TFA_04, 'Upon enable', E_LOG_WARNING, "TFA_04");

			e107::getMessage()->addError(LAN_2FA_INCORRECT_TOTP);
			return false; 
		}

		$this->tfaDebug(__LINE__." ".__METHOD__.": Entered TOTP is correct. Continue adding secret key to EUF.");

		if(!$this->getSecrets()->set($user_id, $secret_key, $step))
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": Could not add secret key to EUF");
			$this->tfaDebug(e107::getDb()->getLastErrorText());

			e107::getMessage()->addError(LAN_2FA_DATABASE_ERROR);
			return false; 
		}

		$this->getAttempts()->clear($user_id);

		$this->tfaDebug(__LINE__." ".__METHOD__.": Secret key has been added to the EUF");
		$this->tfaLog(LAN_2FA_TFA_01, '', E_LOG_INFORMATIVE, "TFA_01", LOG_TO_ADMIN, $this->getLogUser($user_id)); 

		return true; 
	}

	public function generateRecoveryCodes($user_id = USERID)
	{
		$this->tfaDebug(__LINE__." ".__METHOD__.": Start generating recovery codes");

		/* USE THIS WHEN PHP 8.3 IS REQUIRED. FOR NOW, USE SOMETHING THAT IS SUITABLE FOR 8.2 AS WELL. 
		$codes_array_readable 	= array(); 
		$codes_array_hashed 	= array(); 

		$randomizer = new \Random\Randomizer();

	    for ($x = 0; $x <= 9; $x++) 
	    {
	  		$code = $randomizer->getBytesFromString('0123456789ABCDEFGHJKMNPQRSTVWXYZ', 16); 
	  		$code = implode('-', str_split($code, 4)); 
	  		
	  		array_push($codes_array_readable, $code);  

	  		// now hash the code, store it in the hashed codes array
	  		$hashed_code = password_hash($code, PASSWORD_DEFAULT);	
	  		array_push($codes_array_hashed, $hashed_code);
		}*/

		$codes_array_readable 	= array(); 
		$codes_array_hashed 	= array();

		$characters 	= '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
	    $stringLength 	= strlen($characters);
	    $randomString 	= '';
	    
	    for ($x = 0; $x <= 9; $x++) 
	    {
	    	$randomString 	= '';

	        for($i = 0; $i < 16; $i++) 
	        {
	            $randomString .= $characters[random_int(0, $stringLength - 1)];
	        }

	        $code = implode('-', str_split($randomString, 4)); 
		  	array_push($codes_array_readable, $code);  

		    // now hash the code, store it in the hashed codes array
			$hashed_code = password_hash($code, PASSWORD_DEFAULT);	
			array_push($codes_array_hashed, $hashed_code);
	    }

		$codes_array_serialized = serialize($codes_array_hashed);

		$this->tfaDebug(__LINE__." ".__METHOD__.": Serialized recovery codes");
		
		if(!e107::getUserExt()->set($user_id, tfa_secret::RECOVERY_CODES_FIELD, $codes_array_serialized, 'array'))
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": Could not add recovery codes to EUF");

			e107::getMessage()->addError(LAN_2FA_DATABASE_ERROR);
			return false; 
		}

		// Present readable format to user. 
	 	return $codes_array_readable;
	}

	public function removeRecoveryCodes($user_id = USERID)
	{
		$this->tfaDebug(__LINE__." ".__METHOD__.": Start removing recovery codes");

		if($this->getSecrets()->hasField(tfa_secret::RECOVERY_CODES_FIELD) && e107::getUserExt()->set($user_id, tfa_secret::RECOVERY_CODES_FIELD, '') === false)
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": Could not remove recovery codes from EUF");
			return false; 
		}

		return true; 

	}

	/** @return bool false when the code is refused or the database fails, with the reason in {@see e107::getMessage()} */
	public function processDisable($user_id, $totp)
	{
		$this->tfaDebug(__LINE__." ".__METHOD__.": Start disabling TFA");

		if(!$this->verifyTotp($user_id, $totp))
		{
			$this->tfaLog(LAN_2FA_TFA_04, 'Upon disable', E_LOG_WARNING, "TFA_04", LOG_TO_ADMIN, $this->getLogUser($user_id)); 

			e107::getMessage()->addError($this->getCodeError());
			return false; 
		}

		return $this->disable($user_id);
	}

	/** Uses the code up. Returns like {@see tfa_class::processDisable()}. */
	public function disableWithRecoveryCode($user_id, $recovery_code)
	{
		if(!$this->canDisableWithRecoveryCode($user_id) || $this->verifyRecoveryCode($user_id, $recovery_code, 'disable') === false)
		{
			e107::getMessage()->addError(LAN_2FA_INCORRECT_RECOVERYCODE);
			return false;
		}

		$isDone = $this->disable($user_id);

		if(!$this->tfaActivated($user_id))
		{
			$this->reportRecoveryCode($user_id, 'disable', array('valid' => true, 'remaining' => 0));
		}

		return $isDone;
	}

	private function disable($user_id)
	{
		if(!$this->getSecrets()->set($user_id, ''))
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": Could not empty secret_key EUF field");

			e107::getMessage()->addError(LAN_2FA_DATABASE_ERROR);
			return false; 
		}

		if(!$this->removeRecoveryCodes($user_id))
		{
			$this->tfaDebug(__LINE__." ".__METHOD__.": Could not empty recovery_codes EUF field");

			e107::getMessage()->addError(LAN_2FA_DATABASE_ERROR);
			return false; 
		}

		$this->tfaDebug(__LINE__." ".__METHOD__.": secret_key and recovery codes have been removed from EUF field");
		$this->tfaLog(LAN_2FA_TFA_02, '', E_LOG_INFORMATIVE, "TFA_02", LOG_TO_ADMIN, $this->getLogUser($user_id)); 

		return true; 
	}
}