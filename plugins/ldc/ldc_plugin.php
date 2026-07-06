<?php

class ldc_plugin
{
	static public $info = [
		'name'        => 'ldc',
		'showname'    => 'LDC支付',
		'author'      => 'Linux.do Credit',
		'link'        => 'https://credit.linux.do/docs/api',
		'types'       => ['ldcpay'],
		'inputs' => [
			'appurl' => [
				'name' => '接口域名',
				'type' => 'input',
				'note' => '默认：https://credit.linux.do；也可填写到 /epay 或 /epay/pay',
			],
			'appid' => [
				'name' => 'Client ID',
				'type' => 'input',
				'note' => 'LDC 商户 Client ID，对应易支付兼容接口 pid',
			],
			'appkey' => [
				'name' => 'Client Secret',
				'type' => 'input',
				'note' => 'LDC 商户 Client Secret，对应易支付兼容接口 key',
			],
			'appmchid' => [
				'name' => 'LDC支付比例',
				'type' => 'input',
				'note' => '留空默认为 1；例如填 100 时，本地订单 1 元会向 LDC 发起 100 金额',
			],
		],
		'select' => null,
		'note' => 'LDC 使用易支付兼容接口接入，本地支付方式为 ldcpay，上游下单 type 固定传 epay。LDC支付比例用于把本地订单金额换算为 LDC 支付金额。Linux.do Credit 控制台通知 URL 填：[siteurl]pay/ldcnotify/，回调 URI 填：[siteurl]pay/ldcreturn/（兜底，订单会自动传入带订单号的 return_url）',
		'bindwxmp' => false,
		'bindwxa' => false,
	];

	static private function urls($appurl){
		$base = trim($appurl);
		if($base === ''){
			$base = 'https://credit.linux.do';
		}
		$base = rtrim($base, '/');

		if(preg_match('#/epay/pay$#i', $base)){
			$pay = $base;
			$api = preg_replace('#/pay$#i', '', $base);
		}elseif(preg_match('#/epay$#i', $base)){
			$api = $base;
			$pay = $base.'/pay';
		}else{
			$api = $base.'/epay';
			$pay = $api.'/pay';
		}

		return [
			'submit' => $pay.'/submit.php',
			'mapi' => $pay.'/mapi.php',
			'api' => $api.'/api.php',
		];
	}

	static private function sign($params, $key){
		ksort($params);
		$signstr = '';
		foreach($params as $k => $v){
			if($k != 'sign' && $k != 'sign_type' && !is_array($v) && $v !== '' && $v !== null){
				$signstr .= $k.'='.$v.'&';
			}
		}
		$signstr = substr($signstr, 0, -1).$key;
		return md5($signstr);
	}

	static private function ratio(){
		global $channel;

		$ratio = isset($channel['appmchid']) ? trim($channel['appmchid']) : '';
		if($ratio === ''){
			return 1;
		}
		if(!is_numeric($ratio) || $ratio <= 0){
			throw new Exception('LDC支付比例必须为大于 0 的数字');
		}
		return (float)$ratio;
	}

	static private function payMoney($money){
		return number_format(round((float)$money * self::ratio(), 2), 2, '.', '');
	}

	static private function buildParams(){
		global $siteurl, $channel, $order, $ordername, $conf;

		if(empty($channel['appid']) || empty($channel['appkey'])){
			throw new Exception('请先配置 LDC Client ID 与 Client Secret');
		}

		$params = [
			'pid' => trim($channel['appid']),
			'type' => 'epay',
			'notify_url' => $conf['localurl'].'pay/ldcnotify/',
			'return_url' => $siteurl.'pay/return/'.TRADE_NO.'/',
			'out_trade_no' => TRADE_NO,
			'name' => $ordername ? $ordername : $order['name'],
			'money' => self::payMoney($order['realmoney']),
		];
		$params['sign'] = self::sign($params, trim($channel['appkey']));
		$params['sign_type'] = 'MD5';

		return $params;
	}

	static private function buildForm($url, $params){
		$html = '<form id="dopay" action="'.htmlspecialchars($url, ENT_QUOTES, 'UTF-8').'" method="post">';
		foreach($params as $k => $v){
			$html .= '<input type="hidden" name="'.htmlspecialchars($k, ENT_QUOTES, 'UTF-8').'" value="'.htmlspecialchars($v, ENT_QUOTES, 'UTF-8').'"/>';
		}
		$html .= '<input type="submit" value="正在跳转"></form><script>document.getElementById("dopay").submit();</script>';
		return $html;
	}

	static private function request($url, $params){
		$response = get_curl($url, http_build_query($params));
		$result = json_decode($response, true);
		if(!is_array($result)){
			throw new Exception('LDC 下单接口返回异常');
		}
		return $result;
	}

	static public function submit(){
		global $channel;

		try{
			$urls = self::urls($channel['appurl']);
			$params = self::buildParams();
			return ['type'=>'html','data'=>self::buildForm($urls['submit'], $params)];
		}catch(Exception $ex){
			return ['type'=>'error','msg'=>$ex->getMessage()];
		}
	}

	static public function mapi(){
		global $channel, $siteurl;

		try{
			$urls = self::urls($channel['appurl']);
			$params = self::buildParams();
			$result = self::request($urls['mapi'], $params);

			if(isset($result['code']) && intval($result['code']) == 1){
				if(!empty($result['payurl'])){
					return ['type'=>'jump','url'=>$result['payurl']];
				}elseif(!empty($result['qrcode'])){
					return ['type'=>'qrcode','page'=>'bank_qrcode','url'=>$result['qrcode']];
				}elseif(!empty($result['urlscheme'])){
					return ['type'=>'scheme','page'=>'wxpay_mini','url'=>$result['urlscheme']];
				}
				return ['type'=>'jump','url'=>$siteurl.'pay/submit/'.TRADE_NO.'/'];
			}

			return ['type'=>'error','msg'=>isset($result['msg']) ? $result['msg'] : 'LDC 下单失败'];
		}catch(Exception $ex){
			return ['type'=>'error','msg'=>$ex->getMessage()];
		}
	}

	static private function verifyCallback($data){
		global $channel;

		if(empty($data) || empty($data['sign']) || is_array($data['sign'])){
			return false;
		}

		$sign = self::sign($data, trim($channel['appkey']));
		return hash_equals(strtolower($sign), strtolower((string)$data['sign']));
	}

	static private function isPaid($status){
		return $status == 'TRADE_SUCCESS' || $status == 'TRADE_FINISHED';
	}

	static private function queryOrder(){
		global $channel;

		$urls = self::urls($channel['appurl']);
		$params = [
			'act' => 'order',
			'pid' => trim($channel['appid']),
			'key' => trim($channel['appkey']),
			'out_trade_no' => TRADE_NO,
		];
		$response = get_curl($urls['api'].'?'.http_build_query($params));
		$result = json_decode($response, true);
		return is_array($result) ? $result : null;
	}

	static public function notify(){
		global $order;

		$data = !empty($_GET) ? $_GET : $_POST;
		if(self::verifyCallback($data)){
			$out_trade_no = daddslashes($data['out_trade_no']);
			$trade_no = daddslashes($data['trade_no']);
			$buyer = isset($data['buyer']) ? daddslashes($data['buyer']) : null;
			$money = isset($data['money']) ? $data['money'] : 0;

			if(self::isPaid($data['trade_status']) && $out_trade_no == TRADE_NO && round($money, 2) == round(self::payMoney($order['realmoney']), 2)){
				processNotify($order, $trade_no, $buyer);
			}

			return ['type'=>'html','data'=>'success'];
		}

		return ['type'=>'html','data'=>'fail'];
	}

	static public function return(){
		global $order;

		$data = !empty($_GET) ? $_GET : $_POST;
		if(empty($data) || empty($data['sign'])){
			if($order['status'] > 0){
				processReturn($order, $order['api_trade_no']);
			}
			$result = self::queryOrder();
			if(isset($result['code']) && intval($result['code']) == 1 && intval($result['status']) == 1 && round($result['money'], 2) == round(self::payMoney($order['realmoney']), 2)){
				$trade_no = isset($result['trade_no']) ? daddslashes($result['trade_no']) : null;
				processReturn($order, $trade_no);
			}
			return ['type'=>'page','page'=>'return'];
		}elseif(self::verifyCallback($data)){
			$out_trade_no = daddslashes($data['out_trade_no']);
			$trade_no = daddslashes($data['trade_no']);
			$buyer = isset($data['buyer']) ? daddslashes($data['buyer']) : null;
			$money = isset($data['money']) ? $data['money'] : 0;

			if(self::isPaid($data['trade_status'])){
				if($out_trade_no == TRADE_NO && round($money, 2) == round(self::payMoney($order['realmoney']), 2)){
					processReturn($order, $trade_no, $buyer);
				}else{
					return ['type'=>'error','msg'=>'订单信息校验失败'];
				}
			}else{
				return ['type'=>'error','msg'=>'trade_status='.$data['trade_status']];
			}
		}else{
			return ['type'=>'error','msg'=>'验证失败'];
		}
	}
}
