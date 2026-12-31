<?php 
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
$link = $isHttps ? "https" : "http"; 
$link .= "://"; 
$link .= $_SERVER['HTTP_HOST']; 
$link .= $_SERVER['REQUEST_URI'];
if(!isset($_SESSION['userdata']) && !strpos($link, 'login.php')){
	if(!headers_sent()){
		header('Location: ' . base_url . 'admin/login.php');
	}else{
		echo '<script>location.href="' . base_url . 'admin/login.php";</script>';
	}
	exit;
}
if(isset($_SESSION['userdata']) && strpos($link, 'login.php')){
	if(!headers_sent()){
		header('Location: ' . base_url . 'admin/index.php');
	}else{
		echo '<script>location.href="' . base_url . 'admin/index.php";</script>';
	}
	exit;
}
$module = array('','admin','faculty','student');
if(isset($_SESSION['userdata']) && (strpos($link, 'index.php') || strpos($link, 'admin/')) && $_SESSION['userdata']['login_type'] !=  1){
	echo "<script>alert('Access Denied!');location.replace('".base_url.$module[$_SESSION['userdata']['login_type']]."');</script>";
    exit;
}
