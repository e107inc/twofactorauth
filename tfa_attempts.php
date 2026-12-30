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

/** Counts the wrong six-digit codes and passwords given to this plugin for an account, whatever address or session they come from. */
class tfa_attempts
{
	const TYPE = 'tfa_failed_code';

	private const IS_WRONG_CODE = "gen_type = '".self::TYPE."'";

	/** How many wrong codes an account may have within how many seconds. */
	const LIMITS = array(900 => 5, 86400 => 20);

	/** Marks the wrong code at which the member was told. */
	const WARNED = 1;

	private $db;
	private $ip;
	private $row = 0;

	/**
	 * @param e_db $db a handle without a language, because a site may have one table for each
	 * @param string $ip the visitor's address, as {@see eIPHandler::getIP()} gives it
	 */
	public function __construct($db, $ip)
	{
		$this->db = $db;
		$this->ip = $ip;
	}

	/**
	 * Count a code as wrong. Call this before the code is checked, so that codes sent at the same moment are all counted.
	 *
	 * @param int $user_id
	 * @return bool false when the account has no tries left and the code must not be checked
	 */
	public function start($user_id)
	{
		$this->delete("gen_datestamp < :since", array('since' => time() - max(array_keys(self::LIMITS))));

		if(!$this->isWithinLimits($user_id, 1))
		{
			return false;
		}

		$this->row = (int) $this->db->insert('generic', array(
			'gen_type'      => self::TYPE,
			'gen_datestamp' => time(),
			'gen_user_id'   => (int) $user_id,
			'gen_ip'        => $this->ip,
			'gen_intdata'   => 0,
			'gen_chardata'  => '',
		));

		if($this->row && $this->isWithinLimits($user_id, 0))
		{
			return true;
		}

		$this->withdraw();

		return false;
	}

	/** Call this when the code was right after all. The wrong ones before it still count: they may be somebody else's. */
	public function withdraw()
	{
		$this->delete("gen_id = :id", array('id' => $this->row));
	}

	/**
	 * Call this after a wrong code.
	 *
	 * @param int $user_id
	 * @return bool whether to tell the member now: at the fifth wrong code of a day or later, however slowly they came, and once a day
	 */
	public function isWarningDue($user_id)
	{
		$day = max(array_keys(self::LIMITS));

		return $this->count($user_id, $day, " AND gen_id <= :id", array('id' => $this->row)) >= min(self::LIMITS)
			&& $this->count($user_id, $day, " AND gen_intdata = ".self::WARNED) === 0
			&& $this->run("UPDATE `".MPREFIX."generic` SET gen_intdata = ".self::WARNED." WHERE gen_id = :id", array('id' => $this->row));
	}

	/**
	 * Call this when the account gets a new secret.
	 *
	 * @param int $user_id
	 */
	public function clear($user_id)
	{
		$this->delete("gen_user_id = :user_id", array('user_id' => (int) $user_id));
	}

	private function isWithinLimits($user_id, $more)
	{
		foreach(self::LIMITS as $seconds => $limit)
		{
			$count = $this->count($user_id, $seconds);

			if($count === false || $count + $more > $limit)
			{
				return false;
			}
		}

		return true;
	}

	/** @return int|false false when the database gives no answer */
	private function count($user_id, $seconds, $condition = '', $values = array())
	{
		$found = $this->db->select('generic', 'COUNT(*) AS found', self::IS_WRONG_CODE." AND gen_user_id = :user_id AND gen_datestamp > :since".$condition, array(
			'user_id' => (int) $user_id,
			'since'   => time() - $seconds,
		) + $values);

		$row = $found ? $this->db->fetch() : false;

		return $row ? (int) $row['found'] : false;
	}

	private function delete($condition, $values)
	{
		$this->run("DELETE FROM `".MPREFIX."generic` WHERE ".self::IS_WRONG_CODE." AND ".$condition, $values);
	}

	/** @return int|false the number of rows, false when the database gives no answer */
	private function run($statement, $values)
	{
		return $this->db->db_Query(array('PREPARE' => $statement, 'EXECUTE' => $values));
	}
}
