<?php
$nosession = true;
include("./includes/common.php");

if (function_exists("set_time_limit"))
{
	@set_time_limit(0);
}
if (function_exists("ignore_user_abort"))
{
	@ignore_user_abort(true);
}

$s = isset($_GET['s'])?$_GET['s']:exit('404 Not Found');
unset($_GET['s']);
$sitename=isset($_GET['sitename'])?base64_decode($_GET['sitename']):'';
$submit2=true;

if($s == 'ldcnotify/' || $s == 'ldcreturn/'){
	$order_no = isset($_REQUEST['out_trade_no']) ? trim($_REQUEST['out_trade_no']) : '';
	if($s == 'ldcreturn/' && $order_no === '')returnTemplate('/payok.html');
	if(!preg_match('/^[a-zA-Z0-9._\-|]+$/', $order_no))exit('fail');
	if(preg_match('/^[0-9]+$/', $order_no)){
		$trade_no = $order_no;
	}else{
		$trade_no = $DB->getColumn("SELECT trade_no FROM pre_order WHERE out_trade_no=:out_trade_no LIMIT 1", [':out_trade_no'=>$order_no]);
		if(!$trade_no)exit('fail');
	}
	$s = ($s == 'ldcnotify/' ? 'notify' : 'return').'/'.$trade_no.'/';
}

try{
	$result = \lib\Plugin::loadForPay($s);
	\lib\Payment::echoDefault($result);
}catch(Exception $e){
	sysmsg($e->getMessage());
}
