(function ($) {
    'use strict';

    var checkout = $('#alipay-checkout');
    var qrContainer = $('#qrcode');
    var status = checkout.find('.checkout-status');
    var pollTimer;
    var checking = false;
    var manualCheck = false;

    function showStatus(message) {
        status.text(message).prop('hidden', false);
    }

    function queueCheck(delay) {
        pollTimer = setTimeout(checkPayment, delay);
    }

    function checkPayment() {
        if (checking) {
            return;
        }
        clearTimeout(pollTimer);
        checking = true;

        $.ajax({
            url: '/getshop.php',
            dataType: 'json',
            timeout: 10000,
            data: {type: 'alipay', trade_no: checkout.attr('data-trade-no')},
            success: function (data) {
                if (data.code === 1) {
                    showStatus('订单已处理，正在跳转…');
                    window.location.href = data.backurl;
                    return;
                }
                if (manualCheck) {
                    showStatus('您还未完成付款，请继续付款。');
                }
                manualCheck = false;
                checking = false;
                queueCheck(2000);
            },
            error: function (request, textStatus) {
                if (manualCheck) {
                    showStatus('暂时无法查询付款状态，正在重试…');
                }
                checking = false;
                queueCheck(textStatus === 'timeout' ? 1000 : 3000);
            }
        });
    }

    function renderQrCode(codeUrl) {
        var generator = window.qrcode;
        generator.stringToBytes = generator.stringToBytesFuncs['UTF-8'];
        var code = generator(0, 'L');
        code.addData(codeUrl);
        code.make();

        var canvas = document.createElement('canvas');
        canvas.width = 230;
        canvas.height = 230;
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', '支付宝支付二维码');

        var context = canvas.getContext('2d');
        var modules = code.getModuleCount();
        var cellSize = Math.floor(canvas.width / (modules + 8));
        var offset = Math.floor((canvas.width - modules * cellSize) / 2);
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.translate(offset, offset);
        code.renderTo2dContext(context, cellSize);
        qrContainer.append(canvas);
    }

    var codeUrl = qrContainer.attr('data-code-url');
    if (codeUrl !== undefined) {
        if (codeUrl.trim() === '') {
            qrContainer.text('二维码加载失败，请刷新页面重试。');
        } else {
            try {
                renderQrCode(codeUrl);
            } catch (error) {
                qrContainer.text('二维码加载失败，请刷新页面重试。');
            }

            var userAgent = navigator.userAgent;
            if (/iPhone|Android/i.test(userAgent)) {
                checkout.find('.open_app').show();
                var openApp = checkout.find('.btn-open-app');
                if (/MicroMessenger/i.test(userAgent)) {
                    openApp.attr('href', '#').on('click', function (event) {
                        event.preventDefault();
                        showStatus('请点击右上角菜单，在浏览器中打开后付款。');
                    });
                } else {
                    var scheme = 'alipays://platformapi/startapp?appId=20000067&url=' + encodeURIComponent(codeUrl);
                    openApp.attr('href', scheme);
                    window.location.href = scheme;
                }
            }
        }
    } else {
        var qrImage = qrContainer.find('img');
        qrImage.on('error', function () {
            qrContainer.text('二维码加载失败，请刷新页面重试。');
        });
        if (qrImage.length && qrImage[0].complete && !qrImage[0].naturalWidth) {
            qrImage.triggerHandler('error');
        }
    }

    var details = $('#orderDetail');
    details.find('.arrow').on('click', function () {
        if (details.hasClass('detail-open')) {
            details.find('.detail-ct').slideUp(500, function () {
                details.removeClass('detail-open');
            });
        } else {
            details.addClass('detail-open').find('.detail-ct').slideDown(500);
        }
    });

    checkout.find('.btn-check').on('click', function (event) {
        event.preventDefault();
        manualCheck = true;
        checkPayment();
    });
    queueCheck(2000);
}(window.jQuery));
