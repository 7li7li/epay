<?php
include("./inc.php");
$act=isset($_GET['act'])?daddslashes($_GET['act']):null;

@header('Content-Type: application/json; charset=UTF-8');

if(!checkRefererHost(true))showerrorjson('请求来源校验失败，请刷新页面后重试');

$uid=isset($_POST['uid']) ? intval($_POST['uid']) : 0;
$money=isset($_POST['money']) ? daddslashes($_POST['money']) : '';
$payer=isset($_POST['payer']) ? daddslashes($_POST['payer']) : '';
$paytype=isset($_POST['paytype']) ? trim((string)$_POST['paytype']) : '';
$direct=isset($_POST['direct']) ? intval($_POST['direct']) : 0;
$token = isset($_POST['token']) ? (string)$_POST['token'] : '';
$context = null;
if($token && isset($_SESSION['paypage_contexts']) && is_array($_SESSION['paypage_contexts']) && isset($_SESSION['paypage_contexts'][$token]) && is_array($_SESSION['paypage_contexts'][$token])){
	$context = $_SESSION['paypage_contexts'][$token];
}elseif($token && !empty($_SESSION['paypage_token']) && hash_equals((string)$_SESSION['paypage_token'], $token)){
	// Support pages opened before per-token contexts were introduced.
	$context = [
		'uid' => isset($_SESSION['paypage_uid']) ? $_SESSION['paypage_uid'] : 0,
		'paytype' => $paytype,
		'direct' => $direct,
		'typeid' => isset($_SESSION['paypage_typeid']) ? $_SESSION['paypage_typeid'] : 0,
		'channel' => isset($_SESSION['paypage_channel']) ? $_SESSION['paypage_channel'] : 0,
		'rate' => isset($_SESSION['paypage_rate']) ? $_SESSION['paypage_rate'] : 0,
		'paymax' => isset($_SESSION['paypage_paymax']) ? $_SESSION['paypage_paymax'] : 0,
		'paymin' => isset($_SESSION['paypage_paymin']) ? $_SESSION['paypage_paymin'] : 0,
	];
}
if($context && isset($context['created_at']) && (int)$context['created_at'] < time() - 1800)showerrorjson('支付页面已失效，请刷新页面后重试');
if(!$context || !$uid || empty($context['uid']) || $uid != $context['uid'])showerrorjson('支付页面已失效，请刷新页面后重试');
if(isset($context['paytype']) && $context['paytype'] !== '' && $paytype !== $context['paytype'])showerrorjson('支付页面已失效，请刷新页面后重试');
if(isset($context['direct']) && (int)$context['direct'] !== $direct)showerrorjson('支付页面已失效，请刷新页面后重试');
if($money<=0 || !is_numeric($money) || !preg_match('/^[0-9.]+$/', $money))showerrorjson('金额不合法');
if($conf['pay_maxmoney']>0 && $money>$conf['pay_maxmoney'])showerrorjson('最大支付金额是'.$conf['pay_maxmoney'].'元');
if($conf['pay_minmoney']>0 && $money<$conf['pay_minmoney'])showerrorjson('最小支付金额是'.$conf['pay_minmoney'].'元');

if($conf['blockips']){
	$blockips = explode('|',$conf['blockips']);
	if(in_array($clientip, $blockips))showerrorjson('系统异常无法完成付款');
}
if($payer && $conf['blockusers']){
	$blockusers = explode('|',$conf['blockusers']);
	if(in_array($payer, $blockusers))showerrorjson('系统异常无法完成付款');
}

if(!empty($paytype) && !empty($context['typeid'])){
	if(!empty($context['paymin']) && $context['paymin']>0 && $money<$context['paymin']){
		showerrorjson('当前支付通道最小支付金额是'.$context['paymin'].'元');
	}
	if(!empty($context['paymax']) && $context['paymax']>0 && $money>$context['paymax']){
		showerrorjson('当前支付通道最大支付金额是'.$context['paymax'].'元');
	}
}

$userrow = $DB->getRow("SELECT `mode`,`ordername`,`channelinfo` FROM `pre_user` WHERE `uid`='{$uid}' LIMIT 1");
if(!$userrow)showerrorjson('收款方信息无效，请刷新页面后重试');

$trade_no=date("YmdHis").rand(11111,99999);
$return_url=$siteurl.'paypage/success.php?trade_no='.$trade_no;
$domain=getdomain($return_url);
if(!$DB->exec("INSERT INTO `pre_order` (`trade_no`,`out_trade_no`,`uid`,`tid`,`addtime`,`name`,`money`,`notify_url`,`return_url`,`domain`,`ip`,`buyer`,`status`) VALUES (:trade_no, :out_trade_no, :uid, 3, NOW(), :name, :money, :notify_url, :return_url, :domain, :clientip, :buyer, 0)", [':trade_no'=>$trade_no, ':out_trade_no'=>$trade_no, ':uid'=>$uid, ':name'=>'在线收款', ':money'=>$money, ':notify_url'=>$return_url, ':return_url'=>$return_url, ':domain'=>$domain, ':clientip'=>$clientip, ':buyer'=>$payer]))showerrorjson('创建订单失败，请返回重试！');

$_SESSION['paypage_trade_no'] = $trade_no;
if(!isset($_SESSION['paypage_trade_nos']) || !is_array($_SESSION['paypage_trade_nos']))$_SESSION['paypage_trade_nos'] = [];
$_SESSION['paypage_trade_nos'][$trade_no] = time();
$trade_expire = time() - 1800;
foreach($_SESSION['paypage_trade_nos'] as $saved_trade_no=>$created_at){
	if((int)$created_at < $trade_expire)unset($_SESSION['paypage_trade_nos'][$saved_trade_no]);
}

$result=[];
$result['code']=0;
$result['msg']='succ';
$result['trade_no']=$trade_no;
$result['direct']=$direct;

if(!empty($paytype) && !empty($context['typeid']) && !empty($context['channel']) && isset($context['rate'])){
	$typeid = intval($context['typeid']);
	$channel = intval($context['channel']);
	if($direct==1){
		if($userrow['mode']==1){
			$realmoney = round($money*(100+100-$context['rate'])/100,2);
			$getmoney = $money;
		}else{
			$realmoney = $money;
			$getmoney = round($money*$context['rate']/100,2);
		}

		if(!empty($conf['pay_payaddstart'])&&$conf['pay_payaddstart']!=0&&!empty($conf['pay_payaddmin'])&&$conf['pay_payaddmin']!=0&&!empty($conf['pay_payaddmax'])&&$conf['pay_payaddmax']!=0&&$realmoney>=$conf['pay_payaddstart'])$realmoney = $realmoney + randomFloat(round($conf['pay_payaddmin'],2),round($conf['pay_payaddmax'],2));

		$DB->exec("UPDATE pre_order SET type='$typeid',channel='$channel',realmoney='$realmoney',getmoney='$getmoney' WHERE trade_no='$trade_no'");

		$ordername = 'onlinepay'.time();
		if(!empty($userrow['ordername']))$conf['ordername']=$userrow['ordername'];
		$ordername = !empty($conf['ordername'])?ordername_replace($conf['ordername'],$ordername,$uid,$trade_no):$ordername;
		$channel = \lib\Channel::get($channel, $userrow['channelinfo']);
		if(!$channel)showerrorjson('支付通道不存在');
		
		$paydata = \lib\Plugin::loadForJsapi($trade_no,$paytype,$realmoney,$ordername,$payer);
		if($paydata === null || $paydata === false || $paydata === '')showerrorjson('支付参数获取失败，请刷新页面后重试');

		$result['paydata'] = $paydata;
	}else{
		$result['url'] = '../submit2.php?typeid='.$typeid.'&trade_no='.$trade_no;
	}
}else{
	$result['url'] = '../cashier.php?trade_no='.$trade_no;
}

exit(json_encode($result));
