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

/** The visitor's sign-in between the password and the code. */
class tfa_pending
{
	/** Seconds that a sign-in may wait for its code. */
	const MAX_AGE = 600;

	private $session;
	private $db;

	/**
	 * @param e_core_session $session the plugin's own part of the visitor's session
	 * @param e_db $db
	 */
	public function __construct($session, $db)
	{
		$this->session = $session;
		$this->db = $db;
	}

	/**
	 * @param int $user_id
	 * @param string $eventname the core event that asked for the code
	 * @param string $page where to go after the code
	 */
	public function start($user_id, $eventname, $page)
	{
		$this->end();
		$this->session->set('user_id', $user_id);
		$this->session->set('eventname', $eventname);
		$this->session->set('previous_page', $page);
		$this->session->set('started', time());
		$this->session->set('password', $this->getPasswordMark($user_id));
	}

	/**
	 * Note that it couldn't be found out whether the visitor's account needs a code.
	 *
	 * @param string $page where the visitor signed in
	 */
	public function fail($page)
	{
		$this->end();
		$this->session->set('has_failed', true);
		$this->session->set('previous_page', $page);
	}

	/** @return bool */
	public function hasFailed()
	{
		return (bool) $this->session->get('has_failed');
	}

	/** @return bool whether the one that is waiting has waited too long, or the account's password has changed since */
	public function hasExpired()
	{
		$user_id = (int) $this->session->get('user_id');

		return $user_id && (time() - (int) $this->session->get('started') > self::MAX_AGE
			|| !hash_equals($this->getPasswordMark($user_id), (string) $this->session->get('password')));
	}

	/** @return int 0 when no sign-in is waiting */
	public function getUserId()
	{
		return $this->hasExpired() ? 0 : (int) $this->session->get('user_id');
	}

	/** @return string */
	public function getPage()
	{
		return (string) $this->session->get('previous_page');
	}

	/** @return bool false when the code is for something else, such as a forgotten password */
	public function isSignIn()
	{
		return $this->session->get('eventname') === 'user_validlogin';
	}

	/**
	 * @param int $user_id
	 * @return bool whether the visitor has given this account's password and may now sign in to it with a code
	 */
	public function isSignInTo($user_id)
	{
		return $user_id && $this->getUserId() === (int) $user_id && $this->isSignIn();
	}

	public function end()
	{
		$this->session->clearData();
	}

	private function getPasswordMark($user_id)
	{
		$found = $this->db->select('user', 'user_password', 'user_id = :user_id', array('user_id' => (int) $user_id));
		$row = $found ? $this->db->fetch() : array();

		return hash('sha256', (int) $user_id.':'.(isset($row['user_password']) ? $row['user_password'] : ''));
	}
}
