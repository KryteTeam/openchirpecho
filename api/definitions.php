<?php
	require "server.php";

	$IDENTIFY = "Cockatiel";
	$LOGO = "https://kryte.org/cockatiel.jpg";

	$CURRENT_VER = 1;
	$MINIMAL_VER = 1;

	// !!! CHANGE THIS
	$CAPTCHA_FONT = "/usr/share/fonts/truetype/freefont/FreeSans.ttf";

	// simplify making prepared statements so the code doesn't look like shit!

	function prepareStmt($query,$values=[]) {
		global $mysqli;

		if (gettype($query) != "string") {
			throw new Exception("\$query is not a string, while calling prepareStmt");
		}

		$stmt = $mysqli->prepare($query);

		if (!empty($values)) {
			$bindparamtypes = "";

			if (gettype($values) != "array") {
				throw new Exception("\$values is not an array, while calling prepareStmt");
			}

			$nvalues = [];

			foreach ($values as $value) {
				$fvalue = $value;
				$type = gettype($value);
				if ($type == "boolean") {
					if ($value) {
						$fvalue = 1;
					} else {
						$fvalue = 0;
					}
					$bindparamtypes .= "i";
				} else if ($type == "integer") {
					$bindparamtypes .= "i";
				} else if ($type == "double") {
					$bindparamtypes .= "d";
				} else if ($type == "string") {
					$bindparamtypes .= "s";
				} else if ($type == "NULL") {
					$bindparamtypes .= "i";
					$fvalue = 0;
				}
				else {
					throw new Exception("unsupported value of type ${type}, while calling prepareStmt");
				}

				$nvalues[] = $fvalue;
			}

			$stmt->bind_param($bindparamtypes,...$nvalues);
		}

		return $stmt;
	}

	class token {
		public $id = 0;
		public $token = "";	 	 // the token
		public $foracc = 0;	 	 // for which account ID this token is for
		public $expdate = 0;	 // token expiration timestamp, -1 is never
		public $useragent = "";  // user's user-agent
		public $clientident = "";// what the user's client identifies as, for example "chirpecho.fun"

		function delete() {
			$stmt = prepareStmt("DELETE FROM tokens WHERE id=? LIMIT 1",[$this->id]);
			$succeeded = $stmt->execute();

			if (!$succeeded) {
				return false;
			}

			$stmt->close();

			return true;
		}
	}

	class user {
		public $id = 0;
		public $username = "";
		public $displayname = "";// the display name, empty string means none is set
		public $password = "";   // bcrypt hash
		public $email = "";
		public $everified = 0;	 // is the email verified, either 0 or 1
		public $dob = 0;		 // date of birth (unix timestamp)
		public $pfp = "";		 // url to the profile picture
		public $banner = "";	 // url to the banner
		public $bio = "";		 // markdown formatted bio
		public $following = [];  // array containing each ID the user is following
		public $statusemoji = "";// the emoji for the status
		public $status = "";	 // status text
		public $statusuntil = 0; // unix timestamp when to clear the status
		public $admin = 0;		 // 0 or 1
		public $contributor = 0; // 0 or 1
		public $betaprogram = 0; // 0 or 1
		public $joindate = 0;    // unix timestamp when the user joined
		public $banned = 0;	 	 // either 0 or 1
		public $banmodnote = ""; // shown on the ban page
		public $banneduntil = 0; // unix timestamp when to unban the user, 0 is not banned, -1 is a warning, -2 is indefinitely
		public $e2eeon = 0;	     // e2ee stands for end to end encryption, either 0 or 1

		function update() {
			//									 the php burj khalifa

			$stmt = prepareStmt("UPDATE users SET username = ?,
												  displayname = ?,
												  password = ?,
												  email = ?,
												  everified = ?,
												  dob = ?,
												  pfp = ?,
												  banner = ?,
												  bio = ?,
												  following = ?,
												  statusemoji = ?,
												  status = ?,
												  statusuntil = ?,
												  admin = ?,
												  contributor = ?,
												  betaprogram = ?,
												  banned = ?,
												  banmodnote = ?,
												  banneduntil = ?,
												  e2eeon = ? WHERE id = ?",
												  [$this->username,
												   $this->displayname,
												   $this->password,
												   $this->email,
												   $this->everified,
												   $this->dob,
												   $this->pfp,
												   $this->banner,
												   $this->bio,
												   json_encode($this->following),
												   $this->statusemoji,
												   $this->status,
												   $this->statusuntil,
												   $this->admin,
												   $this->contributor,
												   $this->betaprogram,
												   $this->banned,
												   $this->banmodnote,
												   $this->banneduntil,
												   $this->e2eeon,
												   $this->id]);
			$succeeded = $stmt->execute();

			if (!$succeeded) {
				return false;
			}

			$stmt->close();

			return true;
		}
	}

	class message {
		public $id = 0;
		public $author = "";	  // who the message from
		public $sentto = "";	  // for which account this message is for
		public $contents = "";	  // the message text
		public $pgppubkey = "";   // pgp public key of the sender
		public $system = 0;	  	  // 0 or 1, 1 will show up without a profile picture and author name.
		public $deleted = 0;	  // will show up as "Deleted message"

		function update() {
			$stmt = prepareStmt("UPDATE dms SET contents = ?,
												deleted = ? WHERE id = ?",
												  [$this->contents,
												   $this->deleted,
												   $this->id]);
			$succeeded = $stmt->execute();

			if (!$succeeded) {
				return false;
			}

			$stmt->close();

			return true;
		}

		function delete() {
			$this->$contents = "";
			$this->$deleted = 1;

			$stmt = prepareStmt("UPDATE dms SET contents = ?,
												deleted = ? WHERE id = ?",
												  [$this->contents,
												   $this->deleted,
												   $this->id]);
			$succeeded = $stmt->execute();

			if (!$succeeded) {
				return false;
			}

			$stmt->close();

			return true;
		}
	}

	class post {
		public $id = 0;
		public $author = "";
		public $contents = "";
		public $likes = [];	      // json array containing each ID that liked the post
		public $noteauthor = "";  // community note author
		public $note = "";        // community note content
		public $isreply = 0;      // 0 otherwise the id of the post the current post is replying to
		public $isrepost = 0;     // 0 otherwise the id of the post the current post is a repost of
		public $polltitle = "";
		public $pollvalues = [];  // array containing objects, that have a label and the amount of votes
		public $pollvoted = 0;    // total votes
		public $metatags = [];    // admin defined metatags
		public $tags = [];        // hashtags
		public $attachments = []; // array containing urls to attached media
		public $featured = 0;     // either 0 or 1
		public $postedat = 0;	  // time the post was made at (UTC)
		public $postedutcdist = 0;// how far away from UTC the time is (author's timezone)
		public $clientident = ""; // what the author's client identifies as, such as for example: "ChirpEcho for Android" or "chirpecho.fun"
		public $deleted = 0;
		public $deletedreason = "";

		function update() {
			$stmt = prepareStmt("UPDATE posts SET contents = ?,
												likes = ?,
												noteauthor = ?,
												note = ?,
												polltitle = ?,
												pollvalues = ?,
												pollvoted = ?,
												metatags = ?,
												tags = ?,
												attachments = ?,
												featured = ?,
												deleted = ?,
												deletedreason = ? WHERE id = ?",
												  [$this->contents,
												   json_encode($this->likes),
												   $this->noteauthor,
												   $this->note,
												   $this->polltitle,
												   json_encode($this->pollvalues),
												   $this->pollvoted,
												   json_encode($this->metatags),
												   json_encode($this->tags),
												   json_encode($this->attachments),
												   $this->featured,
												   $this->deleted,
												   $this->deletedreason,
												   $this->id]);
			$succeeded = $stmt->execute();

			if (!$succeeded) {
				return false;
			}

			$stmt->close();

			return true;
		}

		function delete($why) {
			if (gettype($why) != "string") {
				throw new Exception("\$why is not a string, while calling delete");
			}

			$this->$contents = "";
			$this->$deleted = 1;
			$this->$deletedreason = $why;

			$stmt = prepareStmt("UPDATE posts SET deleted = ?,
												  deletedreason = ? WHERE id = ?",
												  [$this->deleted,
												   $this->deletedreason,
												   $this->id]);
			$succeeded = $stmt->execute();

			if (!$succeeded) {
				return false;
			}

			$stmt->close();

			return true;
		}
	}

	// sends an error with message to the client

	function apiError($msg = "") {
		$fmsg = $msg;
		if (empty($fmsg)) {
			$fmsg = "API error.";
		}

		$result = [
			"status" => "fail",
			"message" => $fmsg
		];

		die(json_encode($result));
	}

	// sends a success message with extra data if necessary

	function apiSuccess($msg = "",$extra = []) {
		$fmsg = $msg;
		if (empty($fmsg)) {
			$fmsg = "API success.";
		}

		$result = [
			"status" => "success",
			"message" => $fmsg,
			"data" => $extra
		];

		die(json_encode($result));
	}

	// load a token by it's id

	function loadTokenById($id) {
		$stmt = prepareStmt("SELECT * FROM tokens WHERE id=? LIMIT 1",[$id]);
		$succeeded = $stmt->execute();

		if (!$succeeded) {
			return false;
		}

		$result = $stmt->get_result();

		if (!$result) {
			return false;
		}

		$row = $result->fetch_assoc();
		if (empty($row)) {
			return false;
		}

		$stmt->close();

		$otoken = new token();

		$otoken->id = $row["id"];
		$otoken->token = $row["token"];
		$otoken->foracc = $row["foracc"];
		$otoken->expdate = $row["expdate"];
		$otoken->useragent = $row["useragent"];
		$otoken->clientident = $row["clientident"];

		return $otoken;
	}

	// load a token by the token

	function loadTokenByToken($token) {
		$stmt = prepareStmt("SELECT * FROM tokens WHERE token=? LIMIT 1",[$token]);
		$succeeded = $stmt->execute();

		if (!$succeeded) {
			return false;
		}

		$result = $stmt->get_result();

		if (!$result) {
			return false;
		}

		$row = $result->fetch_assoc();
		if (empty($row)) {
			return false;
		}

		$stmt->close();

		$otoken = new token();

		$otoken->id = $row["id"];
		$otoken->token = $row["token"];
		$otoken->foracc = $row["foracc"];
		$otoken->expdate = $row["expdate"];
		$otoken->useragent = $row["useragent"];
		$otoken->clientident = $row["clientident"];

		return $otoken;
	}

	// create new token for user

	function createNewToken($userid,$expdate,$useragent,$clientident) {
		if (gettype($userid) != "integer") {
			throw new Exception("\$userid is not a integer, while calling createNewToken");
		}
		if (gettype($expdate) != "integer") {
			throw new Exception("\$expdate is not a integer, while calling createNewToken");
		}
		if (gettype($useragent) != "string") {
			throw new Exception("\$useragent is not a string, while calling createNewToken");
		}
		if (gettype($useragent) != "string") {
			throw new Exception("\$clientident is not a string, while calling createNewToken");
		}

		function getRandToken() {
			if (PHP_VERSION_ID < 50600) {
				trigger_error("Your PHP version does not have a cryptographically strong algorithm for openssl_random_pseudo_bytes, someone may be able to guess account tokens, please upgrade your PHP version.", E_USER_WARNING);
			}

			return bin2hex(openssl_random_pseudo_bytes(20));
		}

		while ($token = getRandToken()) {
			if (!loadTokenByToken($token)) { break; }
		}

		$stmt = prepareStmt("INSERT INTO tokens (token,foracc,expdate,useragent,clientident) VALUES (?,?,?,?,?)",[$token,$userid,$expdate,$useragent,$clientident]);
		$succeeded = $stmt->execute();

		if (!$succeeded) {
			return false;
		}

		$stmt = prepareStmt("SELECT * FROM tokens WHERE id=LAST_INSERT_ID() LIMIT 1");
		$succeeded = $stmt->execute();

		if (!$succeeded) {
			return false;
		}

		$result = $stmt->get_result();

		if (!$result) {
			return false;
		}

		$row = $result->fetch_assoc();
		if (empty($row)) {
			return false;
		}

		$stmt->close();

		$otoken = new token();

		$otoken->id = $row["id"];
		$otoken->token = $row["token"];
		$otoken->foracc = $row["foracc"];
		$otoken->expdate = $row["expdate"];
		$otoken->useragent = $row["useragent"];
		$otoken->clientident = $row["clientident"];
 
		return $otoken;
	}

	// load user by id

	function loadUserById($id) {
		$stmt = prepareStmt("SELECT * FROM users WHERE id=? LIMIT 1",[$id]);
		$succeeded = $stmt->execute();

		if (!$succeeded) {
			return false;
		}

		$result = $stmt->get_result();

		if (!$result) {
			return false;
		}

		$row = $result->fetch_assoc();
		if (empty($row)) {
			return false;
		}

		$stmt->close();

		$ouser = new user();

		$ouser->id = $row["id"];
		$ouser->username = $row["username"];
		$ouser->displayname = $row["displayname"];
		$ouser->password = $row["password"];
		$ouser->email = $row["email"];
		$ouser->everified = $row["everified"];
		$ouser->dob = $row["dob"];
		$ouser->pfp = $row["pfp"];
		$ouser->banner = $row["banner"];
		$ouser->bio = $row["bio"];
		$ouser->following = json_decode($row["following"]);
		$ouser->statusemoji = $row["statusemoji"];
		$ouser->status = $row["status"];
		$ouser->statusuntil = $row["statusuntil"];
		$ouser->admin = $row["admin"];
		$ouser->contributor = $row["contributor"];
		$ouser->betaprogram = $row["betaprogram"];
		$ouser->joindate = $row["joindate"];
		$ouser->banned = $row["banned"];
		$ouser->banmodnote = $row["banmodnote"];
		$ouser->banneduntil = $row["banneduntil"];
		$ouser->e2eeon = $row["e2eeon"];

		return $ouser;
	}

	// load user by username

	function loadUserByUsername($username) {
		$stmt = prepareStmt("SELECT * FROM users WHERE username=? LIMIT 1",[$username]);
		$succeeded = $stmt->execute();

		if (!$succeeded) {
			return false;
		}

		$result = $stmt->get_result();

		if (!$result) {
			return false;
		}

		$row = $result->fetch_assoc();
		if (empty($row)) {
			return false;
		}

		$stmt->close();

		$ouser = new user();

		$ouser->id = $row["id"];
		$ouser->username = $row["username"];
		$ouser->displayname = $row["displayname"];
		$ouser->password = $row["password"];
		$ouser->email = $row["email"];
		$ouser->everified = $row["everified"];
		$ouser->dob = $row["dob"];
		$ouser->pfp = $row["pfp"];
		$ouser->banner = $row["banner"];
		$ouser->bio = $row["bio"];
		$ouser->following = json_decode($row["following"]);
		$ouser->statusemoji = $row["statusemoji"];
		$ouser->status = $row["status"];
		$ouser->statusuntil = $row["statusuntil"];
		$ouser->admin = $row["admin"];
		$ouser->contributor = $row["contributor"];
		$ouser->betaprogram = $row["betaprogram"];
		$ouser->joindate = $row["joindate"];
		$ouser->banned = $row["banned"];
		$ouser->banmodnote = $row["banmodnote"];
		$ouser->banneduntil = $row["banneduntil"];
		$ouser->e2eeon = $row["e2eeon"];

		return $ouser;
	}

	// create new user

	function createNewUser() {
		$stmt = prepareStmt("SELECT * FROM users ORDER BY id DESC LIMIT 1");
		$succeeded = $stmt->execute();

		$id = 0;

		if (!$succeeded) {
			$id = 0;
		}

		$result = $stmt->get_result();

		if (!$result) {
			$id = 0;
		}

		$row = $result->fetch_assoc();
		if (empty($row)) {
			$id = 0;
		}

		$randuser = "chirpecho_user_" . $row["id"] + 1;
		$joindate = time();

		$stmt = prepareStmt("INSERT INTO users (username,joindate) VALUES (?,?)",[$randuser,$joindate]);
		$succeeded = $stmt->execute();

		if (!$succeeded) {
			return false;
		}

		$stmt = prepareStmt("SELECT * FROM users WHERE id=LAST_INSERT_ID() LIMIT 1");
		$succeeded = $stmt->execute();

		if (!$succeeded) {
			return false;
		}

		$result = $stmt->get_result();

		if (!$result) {
			return false;
		}

		$row = $result->fetch_assoc();
		if (empty($row)) {
			return false;
		}

		$stmt->close();

		$ouser = new user();

		$ouser->id = $row["id"];
		$ouser->username = $row["username"];
		$ouser->displayname = "";
		$ouser->email = "";
		$ouser->everified = 0;
		$ouser->password = "";
		$ouser->dob = 0;
		$ouser->pfp = "";
		$ouser->banner = "";
		$ouser->bio = "";
		$ouser->following = [];
		$ouser->statusemoji = "";
		$ouser->status = "";
		$ouser->statusuntil = 0;
		$ouser->admin = 0;
		$ouser->contributor = 0;
		$ouser->betaprogram = 0;
		$ouser->joindate = $row["joindate"];
		$ouser->banned = 0;
		$ouser->banmodnote = "";
		$ouser->banneduntil = 0;
		$ouser->e2eeon = 1;

		$ouser->update();

		return $ouser;
	}

	// create new post

	function createNewPost() {
		$ouser = new post();

		return $ouser;
	}

	// creates a captcha image with a math problem and a bunch of noise and other stuff
	// the answer is stored in the mysql db and the user only gets a hash

	function createNewCaptcha() {
		global $CAPTCHA_FONT;

		if (!$captcha = imagecreate(200,50)) {
			apiError("Failed to generate Captcha.");
		}

		$r = random_int(70,255);
		$g = random_int(70,255);
		$b = random_int(70,255);

		$background_color = imagecolorallocate($captcha, $r, $g, $b);
		$foreground_color = imagecolorallocate($captcha, $r - 40, $g - 40, $b - 40);

		$n1 = 0;
		$n2 = 0;

		while ($n1 == 0) {
			$n1 = random_int(0,10);
		}
		while ($n2 == 0) {
			$n2 = random_int(-1,10);
		}

		$signs = ["+","-","x"];
		$sign = $signs[random_int(0,2)];

		imagefill($captcha, 0, 0, $background_color);

		for ($i = 0; $i < 10; $i++) {
			$r = random_int(0,255);
			$g = random_int(0,255);	
			$b = random_int(0,255);
			imageline($captcha,random_int(0,25),random_int(0,50),random_int(150,200),random_int(0,50),imagecolorallocate($captcha,$r,$g,$b));
		}

		imagettftext($captcha, 12, 0, random_int(10,55), random_int(30,50), $foreground_color, $CAPTCHA_FONT, strval($n1));
		imagettftext($captcha, 12, 0, random_int(55,80), random_int(30,50), $foreground_color, $CAPTCHA_FONT, strval($sign));
		imagettftext($captcha, 12, 0, random_int(85,130), random_int(30,50), $foreground_color, $CAPTCHA_FONT, strval($n2));
		imagettftext($captcha, 12, 0, 160, 30, $foreground_color, $CAPTCHA_FONT, "=?");

		return $captcha;
	}
?>