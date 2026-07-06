INSERT INTO `pre_type` (`name`, `device`, `showname`, `status`)
SELECT 'ldcpay', 0, 'LDC支付', 1
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `pre_type` WHERE `name`='ldcpay' AND `device`=0
);

INSERT INTO `pre_plugin` (`name`, `showname`, `author`, `link`, `types`)
SELECT 'ldc', 'LDC支付', 'Linux.do Credit', 'https://credit.linux.do/docs/api', 'ldcpay'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `pre_plugin` WHERE `name`='ldc'
);
