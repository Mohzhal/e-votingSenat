<?php

function esc($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function isVotingOpen($conn) {
    $q = mysqli_query($conn, "SELECT v FROM settings WHERE k='voting_open'");
    $d = mysqli_fetch_assoc($q);
    return $d['v'] == "1";
}

function getSetting($conn, $key) {
    $q = mysqli_query($conn, "SELECT v FROM settings WHERE k='$key'");
    $d = mysqli_fetch_assoc($q);
    return $d['v'];
}

function setSetting($conn, $key, $value) {
    mysqli_query($conn, "UPDATE settings SET v='$value' WHERE k='$key'");
}

?>
