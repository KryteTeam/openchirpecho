<?php
	require "base.php";

	$token = $_POST["token"];
	$foracc = $_POST["foracc"];
	$newuserobj = json_decode($_POST["object"]);
	$admin = false;

	if (empty($newuserobj)) {
		apiError("No updated object specified.");
	}

	if (!empty($token)) {
		if (!$ntoken = loadTokenByToken($token)) {
			apiError("Couldn't update user info. (o1s1)");
		}
		if (!$user = loadUserById($ntoken->foracc)) {
			apiError("Couldn't update user info. (o1s2)");
		}

		if ($user->admin == 1) {
			$admin = true;
		}
	} else {
		apiError("Couldn't update user info. (o2s1)");
	}

	$fuser = $user;

	if (!empty($foracc) && gettype($foracc) == "integer") {
		if ($admin) {
			if (!$fuser = loadUserById($foracc)) {
				apiError("Couldn't update user info. (o3s1)");
			}
		} else {
			apiError("Couldn't update user info. (o4s1)");
		}
	}

	// to do: make updates in definitions work the same as here
	$newuserobj->password = false;
if (!$admin) {
	$newuserobj->everified = false;
	$newuserobj->admin = false;
	$newuserobj->contributor = false;
	$newuserobj->betaprogram = false;
	$newuserobj->joindate = false;
	$newuserobj->banned = false;
	$newuserobj->banmodnote = false;
	$newuserobj->banneduntil = false;
}

	if (strlen($newuserobj->displayname) > 25) {
		apiError("Your display name must have less than 25 letters.");
	}

	if (strlen($newuserobj->username) > 25) {
		apiError("Your username must have less than 25 letters.");
	}

	foreach ($newuserobj as $var => $val) {
	    if (isset($fuser->$var)) {
	    	if ($val != false || gettype($val) != "boolean") {
		    	$fuser->$var = $val;
		    }
	    }
	}

	$fuser->update();

	apiSuccess("User info updated.",[$fuser]);
?>