<?php
/*
 * TwoFactorAuth
 *
 * Copyright (C) 2021-2022 e107 Inc. (https://www.e107.org)
 * Released under the terms and conditions of the
 * GNU General Public License (http://www.gnu.org/licenses/gpl.txt)
 *
 */

// plugin.xml
define("LAN_PLUGIN_2FA_NAME", "TwoFactorAuth");
define("LAN_PLUGIN_2FA_DIZ",  "Plugin that adds Two-Factor Authentication (2FA) to e107"); 

// usersettings.php
define("LAN_PLUGIN_2FA_NAME_FULL", "Two Factor Authentication");
define("LAN_2FA_USERSETTING_ENABLE",  "Enable Two Factor Authenthication");
define("LAN_2FA_USERSETTING_DISABLE", "Disable Two Factor Authenthication");

// Recovery codes
define("LAN_2FA_RECOVERY_CODES", "Two Factor Authenthication Recovery Codes"); // used in EUF title

define("LAN_2FA_RECOVERY_CODE_USED_VALID_TITLE", 	"Successful login with Two Factor Authenthication Recovery Code");
define("LAN_2FA_RECOVERY_CODE_USED_VALID_1", 		"A Two Factor Authenthication Recovery Code was just used (at [x]) to successfully login to your account from IP address [y]. If this was not you, your account may be compromised. Please contact the website administrator immediately!");
define("LAN_2FA_RECOVERY_CODE_USED_VALID_2", 		"You have [x] recovery codes remaining. To generate new recovery codes, please disable and re-enable Two Factor Authenthication on your account.");

define("LAN_2FA_RECOVERY_CODE_USED_INVALID_TITLE", 	"Failed attempt to use Two Factor Authenthication Recovery Code");
define("LAN_2FA_RECOVERY_CODE_USED_INVALID_1", 		"Someone just tried to login to your account (at [x]) using a Two Factor Authenthication Recovery Code. This attempt was unsuccessful. Their IP address ([y]) will be banned automatically should the attempts continue.");
define("LAN_2FA_RECOVERY_CODE_USED_INVALID_2", 		"There is no action needed on your part. If the issue persists, please contact the website administrator.");
define("LAN_2FA_RECOVERY_CODE_DISABLE_VALID_TITLE", 	"Two Factor Authentication disabled with a recovery code");
define("LAN_2FA_RECOVERY_CODE_DISABLE_VALID_1", 	"One of your recovery codes was just used (at [x], from IP address [y]) to disable Two Factor Authentication for your account. Your password alone is now enough to sign in, and your other recovery codes no longer work.");
define("LAN_2FA_RECOVERY_CODE_DISABLE_VALID_2", 	"If this was not you, somebody else is using your account: change your password and contact the website administrator immediately! If this was you, you can enable Two Factor Authentication again in your settings, and you will get new recovery codes.");
define("LAN_2FA_RECOVERY_CODE_DISABLE_INVALID_1", 	"Somebody who is signed in to your account just tried (at [x]) to disable Two Factor Authentication with a wrong recovery code. Their IP address ([y]) will be banned automatically should the attempts continue.");
define("LAN_2FA_RECOVERY_CODE_DISABLE_INVALID_2", 	"If this was not you, somebody else is using your account: change your password and contact the website administrator immediately! If this was you, you can ignore this email.");
define("LAN_2FA_RECOVERY_CODE_REACHED_FAILLIMIT", 	"TwoFactorAuth: More than [x] failed attempts to use a recovery code.");
define("LAN_2FA_RECOVERYCODES_NOT_GENERATED_YET", 	"There are no recovery codes set yet. Please disable and re-enable Two Factor Authentication to generate them."); 

// Wrong codes
define("LAN_2FA_WRONG_CODES_TITLE", 	"Wrong Two Factor Authentication codes for your account");
define("LAN_2FA_WRONG_CODES_1", 		"Several wrong 6-digit codes have been entered for your account within a day, the last one at [x] from IP address [y]. After too many of them, no codes are accepted for a while.");
define("LAN_2FA_WRONG_CODES_2", 		"If this was not you, somebody else may know your password. Please change it as soon as possible.");

// Sign-in
define("LAN_2FA_SIGNIN_EXPIRED", "Your sign-in has expired. Please sign in again.");
define("LAN_2FA_SIGNIN_FAILED", "Two Factor Authentication could not check whether your account needs a code, so you have not been signed in. Please try again, or contact the website administrator.");

// Settings
define("LAN_2FA_NOT_IN_SETTINGS", "Two Factor Authentication can only be switched on and off on its own page.");

// Update
define("LAN_2FA_SECRETS_NOT_MOVED", "The update of Two Factor Authentication is not finished: the members' secret keys could not be moved to their new field. Signing in still works, with codes. Please run the update again: Tools > Database > Check for Updates.");

// Event logging
define("LAN_2FA_TFA_01", "TFA Enabled"); 
define("LAN_2FA_TFA_02", "TFA Disabled"); 
define("LAN_2FA_TFA_03", "TFA TOTP valid"); 
define("LAN_2FA_TFA_04", "TFA TOTP invalid"); 
define("LAN_2FA_TFA_05", "TFA Recovery Code valid"); 
define("LAN_2FA_TFA_06", "TFA Recovery Code invalid"); 
define("LAN_2FA_TFA_07", "TFA Recovery Code floodlimit"); 
define("LAN_2FA_TFA_08", "TFA Disabled by administrator");
define("LAN_2FA_TFA_09", "TFA TOTP invalid several times, user notified");
define("LAN_2FA_TFA_10", "TFA Password invalid");