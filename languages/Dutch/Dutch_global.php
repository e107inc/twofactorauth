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
define("LAN_PLUGIN_2FA_DIZ",  "Plug-in die twee-factor-authenticatie (2FA) toevoegt aan e107"); 

// usersettings.php
define("LAN_PLUGIN_2FA_NAME_FULL", "Twee-factor-authenticatie");
define("LAN_2FA_USERSETTING_ENABLE",  "Schakel twee-factor-authenticatie in");
define("LAN_2FA_USERSETTING_DISABLE", "Schakel twee-factor-authenticatie uit");

// herstelcodes (recovery codes)
define("LAN_2FA_RECOVERY_CODES", "Twee-factor-authenticatie herstelcodes"); // used in EUF title

define("LAN_2FA_RECOVERY_CODE_USED_VALID_TITLE", 	"Succesvolle login met twee-factor-authenticatie herstelcode");
define("LAN_2FA_RECOVERY_CODE_USED_VALID_1", 		"Een twee-factor-authenticatie herstelcode is zojuist (op [x]) gebruikt om succesvol in te loggen op jouw account vanaf het IP adres [y]. Als je dit niet zelf hebt gedaan, dan is je account mogelijk niet meer goed beveiligd. Neem dan direct contact op met de websitebeheerder!");
define("LAN_2FA_RECOVERY_CODE_USED_VALID_2", 		"Je hebt nog [x] herstelcodes over. Schakel twee-factor-authenticatie uit en weer opnieuw in om nieuwe herstelcodes te genereren.");

define("LAN_2FA_RECOVERY_CODE_USED_INVALID_TITLE", 	"Mislukte poging om een twee-factor-authenticatie herstelcode te gebruiken");
define("LAN_2FA_RECOVERY_CODE_USED_INVALID_1", 		"Iemand heeft zojuist (op [x]) geprobeerd om met een twee-factor-authenticatie herstelcode in te loggen op jouw account. Deze poging was niet succesvol. Het IP adres ([y]) zal automatisch worden geblokkeerd als deze pogingen worden doorgezet.");
define("LAN_2FA_RECOVERY_CODE_USED_INVALID_2", 		"Er is geen actie van jou nodig. Neem contact op met de websitebeheerder als de pogingen door blijven gaan.");
define("LAN_2FA_RECOVERY_CODE_DISABLE_VALID_TITLE", 	"Twee-factor-authenticatie uitgeschakeld met een herstelcode");
define("LAN_2FA_RECOVERY_CODE_DISABLE_VALID_1", 	"Een van je herstelcodes is zojuist (op [x], vanaf het IP adres [y]) gebruikt om twee-factor-authenticatie voor jouw account uit te schakelen. Alleen je wachtwoord is nu genoeg om in te loggen, en je andere herstelcodes werken niet meer.");
define("LAN_2FA_RECOVERY_CODE_DISABLE_VALID_2", 	"Als je dit niet zelf hebt gedaan, dan gebruikt iemand anders je account: wijzig je wachtwoord en neem direct contact op met de websitebeheerder! Als je dit wel zelf hebt gedaan, dan kun je twee-factor-authenticatie weer inschakelen in je instellingen. Je krijgt dan nieuwe herstelcodes.");
define("LAN_2FA_RECOVERY_CODE_DISABLE_INVALID_1", 	"Iemand die is ingelogd op jouw account heeft zojuist (op [x]) geprobeerd om twee-factor-authenticatie uit te schakelen met een onjuiste herstelcode. Het IP adres ([y]) zal automatisch worden geblokkeerd als deze pogingen worden doorgezet.");
define("LAN_2FA_RECOVERY_CODE_DISABLE_INVALID_2", 	"Als je dit niet zelf hebt gedaan, dan gebruikt iemand anders je account: wijzig je wachtwoord en neem direct contact op met de websitebeheerder! Als je dit wel zelf hebt gedaan, dan kun je deze e-mail negeren.");
define("LAN_2FA_RECOVERY_CODE_REACHED_FAILLIMIT", 	"TwoFactorAuth: Meer dan [x] mislukte pogingen om een herstelcode te gebruiken.");
define("LAN_2FA_RECOVERYCODES_NOT_GENERATED_YET", 	"Er zijn nog geen herstelcodes aangemaakt. Schakel twee-factor-authenticatie uit en weer in om deze te genereren.");

// Onjuiste codes
define("LAN_2FA_WRONG_CODES_TITLE", 	"Onjuiste codes voor twee-factor-authenticatie op jouw account");
define("LAN_2FA_WRONG_CODES_1", 		"Er zijn binnen een dag meerdere onjuiste 6-cijferige codes ingevoerd voor jouw account, de laatste op [x] vanaf het IP adres [y]. Na te veel onjuiste codes worden er een tijdje geen codes geaccepteerd.");
define("LAN_2FA_WRONG_CODES_2", 		"Als je dit niet zelf hebt gedaan, dan kent iemand anders misschien je wachtwoord. Wijzig het zo snel mogelijk.");

// Sign-in
define("LAN_2FA_SIGNIN_EXPIRED", "Je inlogpoging is verlopen. Log opnieuw in.");
define("LAN_2FA_SIGNIN_FAILED", "Twee-factor-authenticatie kon niet nagaan of voor jouw account een code nodig is. Daarom ben je niet ingelogd. Probeer het opnieuw of neem contact op met de websitebeheerder.");

// Settings
define("LAN_2FA_NOT_IN_SETTINGS", "Twee-factor-authenticatie kan alleen op de eigen pagina worden in- en uitgeschakeld.");

// Update
define("LAN_2FA_SECRETS_NOT_MOVED", "De update van twee-factor-authenticatie is niet voltooid: de geheime sleutels van de leden konden niet naar hun nieuwe veld worden verplaatst. Inloggen werkt nog steeds, met codes. Voer de update opnieuw uit via het onderdeel Database, waar je op updates kunt controleren.");

// Event logging
define("LAN_2FA_TFA_01", "TFA Ingeschakeld"); 
define("LAN_2FA_TFA_02", "TFA Uitgeschakeld"); 
define("LAN_2FA_TFA_03", "TFA TOTP geldig"); 
define("LAN_2FA_TFA_04", "TFA TOTP ongeldig"); 
define("LAN_2FA_TFA_05", "TFA Herstelcode geldig"); 
define("LAN_2FA_TFA_06", "TFA Herstelcode ongeldig"); 
define("LAN_2FA_TFA_07", "TFA Herstelcode blokkade"); 
define("LAN_2FA_TFA_08", "TFA Uitgeschakeld door websitebeheerder");
define("LAN_2FA_TFA_09", "TFA TOTP meerdere keren ongeldig, gebruiker ingelicht");
define("LAN_2FA_TFA_10", "TFA Wachtwoord ongeldig");