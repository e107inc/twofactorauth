<?php
/*
 * e107 website system
 *
 * Copyright (C) 2008-2014 e107 Inc (e107.org)
 * Released under the terms and conditions of the
 * GNU General Public License (http://www.gnu.org/licenses/gpl.txt)
 *
 */

if (!defined('e107_INIT')) { exit; }

require_once(e_PLUGIN."twofactorauth/twofactorauth_class.php");

class twofactorauth_user 
{		
		
	function profile($udata)  // display on user profile page.
	{

	}

	/**
	 * The same field format as admin-ui, with the addition of 'fieldType', 'read', 'write', 'applicable' and 'required' as used in extended fields table.
	 *
	 * @return array
	 */
	function settings()
	{
		// Required options
		/*
			<option value='0'>No - Will not show on signup page</option>
			<option value='1'>Yes - Will show on signup page</option>
			<option value='2'>No - Show on signup page</option>
		*/

		//$required = e107::getPref(''); 
		//$required = 1;  


		// Applicable ()


		$fields = array();
		$fields['secret_key'] = array(
			'title' 		=> LAN_PLUGIN_2FA_NAME_FULL,  
			'read'			=> e_UC_NOBODY, 
			'write'			=> e_UC_MEMBER,
			'fieldType' 	=> 'varchar(255)',       
			'type' 			=> 'method', 
			'data'			=> 'str', 
			'nolist'		=> true,
			//'applicable'	=> $applicable,
			'required'		=> false,
		); 

        return $fields;

	}

	function delete()
	{

	}
	
}

class twofactorauth_user_form extends e_form
{

	public function user_plugin_twofactorauth_secret_key($curVal, $mode, $att = array())
	{
		$lan = LAN_2FA_USERSETTING_ENABLE; 

		$tfa_class = new tfa_class();
		$tfaActivated = $tfa_class->tfaActivated(USERID);

		if($tfaActivated)
		{
			$lan = LAN_2FA_USERSETTING_DISABLE; 
		}

		$url = e107::url('twofactorauth', 'setup');

		$text = "<a href=".$url.">".$lan."</a>";

		if(e107::getPlugPref('twofactorauth', 'tfa_recoverycodes') && e107::getUserExt()->get(USERID, "user_plugin_twofactorauth_recovery_codes") == false && $tfaActivated)
		{
			$text .= "<br> <i>".LAN_2FA_RECOVERYCODES_NOT_GENERATED_YET."</i>";
		}	

		return $text;
	}
}