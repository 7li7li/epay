<?php
// 支付宝扫码支付页面

if(!defined('IN_PLUGIN'))exit();
$qrCode = htmlspecialchars((string) ($code_url ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$isQrImage = strpos($qrCode, 'data:image/') === 0;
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
<?php if ($isQrImage): ?>
<div class="qr-image" id="qrcode"><img src="<?php echo $qrCode?>" alt="支付宝支付二维码"></div>
<?php else: ?>
<div class="qr-image" id="qrcode" data-code-url="<?php echo $qrCode?>">
    <noscript>请启用 JavaScript 后刷新页面以显示支付二维码。</noscript>
</div>
<?php endif; ?>
<div class="open_app" style="display: none;">
    <a class="btn-open-app">打开支付宝APP继续付款</a><br/><br/><br/>
    <a href="#" class="btn-check">我已付款，返回查看订单</a>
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
<?php if (!$isQrImage): ?>
<script src="/assets/js/qrcode-generator.min.js"></script>
<?php endif; ?>
<script src="/assets/js/jquery.min.js"></script>
<script src="/assets/js/alipay-checkout.js"></script>
</body>
</html>
