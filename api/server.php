<?php
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $mysqli = new mysqli("localhost",
                         "root",
                         "",
                         "chirpecho");

    if ($mysqli->connect_error) {
        http_response_code(500);
        exit();
    }
?>
