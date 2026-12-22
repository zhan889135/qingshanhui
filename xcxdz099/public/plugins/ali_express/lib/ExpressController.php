<?php

namespace plugins\ali_express\lib;

class ExpressController
{
    protected $app_code = '';

    public function __construct($app_code)
    {
        $this->app_code = $app_code;
    }

    public function query($num, $abbr, $customer_name = '')
    {
        $host = "https://wuliu.market.alicloudapi.com";  // API 访问链接
        $path = "/kdi";  // API 访问后缀
        $method = "GET";  // 请求方法
        $headers = array();
        array_push($headers, "Authorization:APPCODE " . $this->app_code);
        $querys = "no=" . urlencode($num) . "&type=" . urlencode($abbr);  // 参数
        $bodys = "";  // 请求体为空
        $url = $host . $path . "?" . $querys;

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_FAILONERROR, false);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HEADER, true);

        // 如果是https，关闭SSL验证
        if (1 == strpos("$" . $host, "https://")) {
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        }

        $out_put = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        list($header, $body) = explode("\r\n\r\n", $out_put, 2);

        // 检查HTTP状态码并返回相应的错误信息
        if ($httpCode == 200) {
            $body = json_decode($body, true);
            $result = [
                'status' => 'success',
                'message' => '正常请求计费(其他均不计费)',
                'data' => $body['result'] ?? []
            ];
        } else {
            $error_message = "未知错误";
            if ($httpCode == 400 && strpos($header, "Invalid Param Location") !== false) {
                $error_message = "参数错误";
            } elseif ($httpCode == 400 && strpos($header, "Invalid AppCode") !== false) {
                $error_message = "AppCode错误";
            } elseif ($httpCode == 400 && strpos($header, "Invalid Url") !== false) {
                $error_message = "请求的 Method、Path 或者环境错误";
            } elseif ($httpCode == 403 && strpos($header, "Unauthorized") !== false) {
                $error_message = "服务未被授权（或URL和Path不正确）";
            } elseif ($httpCode == 403 && strpos($header, "Quota Exhausted") !== false) {
                $error_message = "套餐包次数用完";
            } elseif ($httpCode == 403 && strpos($header, "Api Market Subscription quota exhausted") !== false) {
                $error_message = "套餐包次数用完，请续购套餐";
            } elseif ($httpCode == 500) {
                $error_message = "API网关错误";
            } elseif ($httpCode == 0) {
                $error_message = "URL错误";
            } else {
                $headers = explode("\r\n", $header);
                $headList = array();
                foreach ($headers as $head) {
                    $value = explode(':', $head);
                    if (count($value) > 1) {
                        $headList[$value[0]] = $value[1];
                    }
                }
                $error_message = isset($headList['x-ca-error-message']) ? $headList['x-ca-error-message'] : "参数名错误 或 其他错误";
            }

            $result = [
                'status' => 'error',
                'message' => $error_message,
                'http_code' => $httpCode
            ];
        }

        return $result;
    }
}
