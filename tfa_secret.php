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

/** The members' secret keys, in a system field of their own. */
class tfa_secret
{
	const FIELD = 'user_plugin_twofactorauth_secret';

	/** Shows the link on the settings page. Up to 2.0.1 the secrets were in this field: one in it counts only if it is base32 and {@see tfa_secret::FIELD} is empty. */
	const OLD_FIELD = 'user_plugin_twofactorauth_secret_key';

	private const BASE32 = '^[A-Z2-7]+=*$';

	/** SQL for the rule on {@see tfa_secret::OLD_FIELD}. */
	private const OLD_FIELD_COUNTS = self::OLD_FIELD." REGEXP '".self::BASE32."' AND ".self::OLD_FIELD." NOT REGEXP '[^A-Z2-7=]'";

	/** The time step of the last six-digit code a member has used. */
	const LAST_STEP_FIELD = 'user_plugin_twofactorauth_last_step';

	const RECOVERY_CODES_FIELD = 'user_plugin_twofactorauth_recovery_codes';

	private $db;

	/** @param e_db $db */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * @param int $user_id
	 * @return string empty for a member who doesn't use 2FA
	 * @throws RuntimeException when the database gives no answer
	 */
	public function get($user_id)
	{
		$found = $this->db->select('user_extended', '*', "user_extended_id = :user_id", array('user_id' => (int) $user_id));
		$this->failUnless($found !== false);

		$row = $found ? $this->db->fetch() : array();

		if(!empty($row[self::FIELD]))
		{
			return $row[self::FIELD];
		}

		$old = isset($row[self::OLD_FIELD]) ? $row[self::OLD_FIELD] : '';

		return preg_match('/'.self::BASE32.'/Di', $old) ? strtoupper($old) : '';
	}

	/**
	 * @param int $user_id
	 * @param string $secret in base32, empty to switch 2FA off
	 * @param int $step the time step of the code that switched 2FA on
	 * @return bool whether this is the member's secret now
	 * @throws RuntimeException when the database gives no answer
	 */
	public function set($user_id, $secret, $step = 0)
	{
		if($secret !== '' && !preg_match('/'.self::BASE32.'/D', $secret))
		{
			return false;
		}

		$row = array(
			self::FIELD           => $secret,
			self::OLD_FIELD       => $this->hasField(self::FIELD) ? '' : $secret,
			self::LAST_STEP_FIELD => (int) $step,
		);
		$fields = array();
		$values = array('user_id' => (int) $user_id);

		foreach($row as $field => $value)
		{
			if($this->hasField($field))
			{
				$fields[] = $field." = :".$field;
				$values[$field] = $value;
			}
		}

		if(!$fields)
		{
			return $secret === '';
		}

		$fields = implode(", ", $fields);
		$written = $this->run("INSERT INTO `".MPREFIX."user_extended` SET user_extended_id = :user_id, ".$fields." ON DUPLICATE KEY UPDATE ".$fields, $values);

		return $written !== false && $this->get($user_id) === $secret;
	}

	/**
	 * Record that a code was used, so that neither it nor an older one is accepted again.
	 *
	 * @param int $user_id
	 * @param int $step the time step the code belongs to
	 * @return bool false when this code or a newer one has been used already; always true without the field
	 * @throws RuntimeException when the database gives no answer
	 */
	public function useStep($user_id, $step)
	{
		if(!$this->hasField(self::LAST_STEP_FIELD))
		{
			return true;
		}

		$updated = $this->run(
			"UPDATE `".MPREFIX."user_extended` SET ".self::LAST_STEP_FIELD." = :step WHERE user_extended_id = :user_id AND COALESCE(".self::LAST_STEP_FIELD.", 0) < :step",
			array('user_id' => (int) $user_id, 'step' => (int) $step)
		);
		$this->failUnless($updated !== false);

		return $updated > 0;
	}

	/** @return string SQL for what {@see tfa_secret::get()} returns, in a query on user_extended for many members */
	public function getSql()
	{
		$sources = array();

		if($this->hasField(self::FIELD))
		{
			$sources[] = "NULLIF(".self::FIELD.", '')";
		}

		if($this->hasField(self::OLD_FIELD))
		{
			$sources[] = "IF(".self::OLD_FIELD_COUNTS.", UPPER(".self::OLD_FIELD."), NULL)";
		}

		$sources[] = "''";

		return "COALESCE(".implode(", ", $sources).")";
	}

	/** @return bool whether the plugin's update has to run, for the first time or again */
	public function needsMove()
	{
		foreach(array(self::FIELD, self::LAST_STEP_FIELD, self::RECOVERY_CODES_FIELD) as $field)
		{
			if(!$this->hasField($field))
			{
				return true;
			}
		}

		return $this->hasField(self::OLD_FIELD)
			&& $this->db->select('user_extended', 'user_extended_id', self::OLD_FIELD_COUNTS." AND COALESCE(".self::FIELD.", '') = '' LIMIT 1");
	}

	/**
	 * Move the secrets out of the old field. Called when the plugin is installed, updated or repaired.
	 *
	 * @return bool false when secrets may still be in the old field
	 */
	public function moveAll()
	{
		if(!$this->hasField(self::OLD_FIELD))
		{
			return true;
		}

		if(!$this->hasField(self::FIELD))
		{
			return $this->db->select('user_extended', 'user_extended_id', self::OLD_FIELD_COUNTS." LIMIT 1") === 0;
		}

		return $this->db->update('user_extended', self::FIELD." = ".$this->getSql().", ".self::OLD_FIELD." = '' WHERE ".self::OLD_FIELD." != ''") !== false;
	}

	/** @return int|false the number of rows, false when the database gives no answer */
	private function run($statement, $values)
	{
		return $this->db->db_Query(array('PREPARE' => $statement, 'EXECUTE' => $values));
	}

	/**
	 * One is missing before the plugin's update has added it, and after it was deleted, as {@see tfa_secret::OLD_FIELD} can be under Admin > Extended User Fields.
	 *
	 * @param string $field
	 * @return bool
	 * @throws RuntimeException when the database gives no answer
	 */
	public function hasField($field)
	{
		$found = $this->db->gen("SHOW COLUMNS FROM `#user_extended` LIKE '".$field."'");
		$this->failUnless($found !== false);

		return $found > 0;
	}

	private function failUnless($isAnswered)
	{
		if(!$isAnswered)
		{
			throw new RuntimeException("The database gives no answer about the secret keys.");
		}
	}
}
