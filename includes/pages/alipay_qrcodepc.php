<?php
// 支付宝扫码支付页面

if(!defined('IN_PLUGIN'))exit();
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="initial-scale=1, maximum-scale=1, user-scalable=no, width=device-width">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta http-equiv="Content-Language" content="zh-cn">
<meta name="renderer" content="webkit">
<title>支付宝扫码支付</title>
<link href="/assets/css/alipay_pay.css?v=3" rel="stylesheet" media="screen">
</head>
<body>
<div class="body">
<h1 class="mod-title">
<span class="ico-wechat"></span><span class="text">支付宝扫码支付</span>
</h1>
<div class="mod-ct" id="alipay-checkout" data-trade-no="<?php echo htmlspecialchars($order['trade_no'], ENT_QUOTES, 'UTF-8')?>">
<div class="order">
</div>
<div class="amount">￥<?php echo $order['realmoney']?></div>
<div class="qr-image" id="qrcode">
    <iframe src="<?php echo htmlspecialchars($code_url, ENT_QUOTES, 'UTF-8')?>" title="支付宝支付二维码" width="230" height="230" frameborder="0" scrolling="no"></iframe>
</div>
<div class="open_app">
    <a class="btn-open-app" href="<?php echo htmlspecialchars($code_url.'?standalone=1', ENT_QUOTES, 'UTF-8')?>" target="_top">二维码未显示？前往支付宝付款</a>
</div>
<p class="checkout-status" role="status" hidden></p>
<div class="detail" id="orderDetail">
<dl class="detail-ct" style="display: none;">
<dt>购买物品</dt>
<dd id="productName"><?php echo $order['name']?></dd>
<dt>商户订单号</dt>
<dd id="billId"><?php echo $order['trade_no']?></dd>
<dt>创建时间</dt>
<dd id="createTime"><?php echo $order['addtime']?></dd>
</dl>
<a href="javascript:void(0)" class="arrow"><i class="ico-arrow"></i></a>
</div>
<div class="tip">
<span class="dec dec-left"></span>
<span class="dec dec-right"></span>
<div class="ico-scan"></div>
<div class="tip-text">
<p>请使用支付宝扫一扫</p>
<p>扫描二维码完成支付</p>
</div>
</div>
<div class="tip-text">
</div>
</div>
<script src="/assets/js/jquery.min.js"></script>
<script src="/assets/js/alipay-checkout.js"></script>
</body>
</html>
