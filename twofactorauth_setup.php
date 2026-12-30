<?php
/*
 * TwoFactorAuth
 *
 * Copyright (C) 2021-2026 e107 Inc. (https://www.e107.org)
 * Released under the terms and conditions of the
 * GNU General Public License (http://www.gnu.org/licenses/gpl.txt)
 *
 */

if (!defined('e107_INIT')) { exit; }

require_once(__DIR__.'/tfa_secret.php');

class twofactorauth_setup
{
	public function install_post($var)
	{
		$this->moveSecrets();
	}

	public function upgrade_post($var)
	{
		$this->moveSecrets();
	}

	/** Runs after "Repair", which marks the new version as installed without calling {@see twofactorauth_setup::upgrade_post()}. */
	public function refresh_post($var)
	{
		$this->moveSecrets();
	}

	public function upgrade_required()
	{
		return $this->getSecrets()->needsMove();
	}

	private function moveSecrets()
	{
		try
		{
			$isMoved = $this->getSecrets()->moveAll();
		}
		catch(RuntimeException $e)
		{
			$isMoved = false;
		}

		if(!$isMoved)
		{
			e107::getMessage()->addError(defset('LAN_2FA_SECRETS_NOT_MOVED', "The update of Two Factor Authentication is not finished: the members' secret keys could not be moved to their new field. Signing in still works, with codes. Please run the update again: Tools > Database > Check for Updates."));
		}
	}

	private function getSecrets()
	{
		return new tfa_secret(e107::getDb('twofactorauth'));
	}
}
