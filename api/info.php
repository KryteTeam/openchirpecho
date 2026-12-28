<?php
	require "base.php";

	$ruser = $_GET["user"];
	$token = $_POST["token"];

	if (empty($ruser)) {
		if (!$ntoken = loadTokenByToken($token)) {
			apiError("Couldn't get user info. (o1s1)");
		}
		if (!$user = loadUserById($ntoken->foracc)) {
			apiError("Couldn't get user info. (o1s2)");
		}
	} else {
		if (!$user = loadUserByUsername($ruser)) {
			apiError("Couldn't get user info. (o2s1)");
		}
	}

	$anonymize = true;
	if (!empty($token) && $tuser = loadUserById(loadTokenByToken($token)->foracc)) {
		if ($tuser->id == $user->id) { $anonymize = false; }
	}

	// no one should have the pass hash
	$user->password = 500;

	// this info should only be visible by account owner
	if ($anonymize) {
		$user->email = 500;
		$user->everified = 500;
		$user->banmodnote = 500;
		$user->banneduntil = 500;
	}

	// do not update $user in any case!

	apiSuccess("User info retreived.",[$user]);
?>