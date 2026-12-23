<?php

declare(strict_types=1);
/**
 * +----------------------------------------------------------------------
 * | ThinkAdmin Plugin for ThinkAdmin
 * +----------------------------------------------------------------------
 * | 版权所有 2014~2026 ThinkAdmin [ thinkadmin.top ]
 * +----------------------------------------------------------------------
 * | 官方网站: https://thinkadmin.top
 * +----------------------------------------------------------------------
 * | 开源协议 ( https://mit-license.org )
 * | 免责声明 ( https://thinkadmin.top/disclaimer )
 * | 会员特权 ( https://thinkadmin.top/vip-introduce )
 * +----------------------------------------------------------------------
 * | gitee 代码仓库：https://gitee.com/zoujingli/ThinkAdmin
 * | github 代码仓库：https://github.com/zoujingli/ThinkAdmin
 * +----------------------------------------------------------------------
 */

namespace think\admin\extend;

/**
 * 随机数码管理扩展.
 * @class CodeExtend
 */
class CodeExtend
{
    /**
     * 生成 UUID 编码
     */
    public static function uuid(): string
    {
        $chars = md5(uniqid(strval(mt_rand(0, 9999)), true));
        $value = substr($chars, 0, 8) . '-' . substr($chars, 8, 4) . '-';
        $value .= substr($chars, 12, 4) . '-' . substr($chars, 16, 4) . '-';
        return strtoupper($value . substr($chars, 20, 12));
    }

    /**
     * 生成随机编码
     * @param int $size 编码长度
     * @param int $type 编码类型(1纯数字,2纯字母,3数字字母)
     * @param string $prefix 编码前缀
     */
    public static function random(int $size = 10, int $type = 1, string $prefix = ''): string
    {
        $numbs = '0123456789';
        $chars = 'abcdefghijklmnopqrstuvwxyz';
        if ($type === 1) {
            $chars = $numbs;
        }
        if ($type === 3) {
            $chars = "{$numbs}{$chars}";
        }
        $code = $prefix . $chars[rand(1, strlen($chars) - 1)];
        while (strlen($code) < $size) {
            $code .= $chars[rand(0, strlen($chars) - 1)];
        }
        return $code;
    }

    /**
     * 生成日期编码
     * @param int $size 编码长度
     * @param string $prefix 编码前缀
     */
    public static function uniqidDate(int $size = 16, string $prefix = ''): string
    {
        if ($size < 14) {
            $size = 14;
        }
        $code = $prefix . date('Ymd') . (date('H') + date('i')) . date('s');
        while (strlen($code) < $size) {
            $code .= rand(0, 9);
        }
        return $code;
    }

    /**
     * 生成数字编码
     * @param int $size 编码长度
     * @param string $prefix 编码前缀
     */
    public static function uniqidNumber(int $size = 12, string $prefix = ''): string
    {
        $time = strval(time());
        if ($size < 10) {
            $size = 10;
        }
        $code = $prefix . (intval($time[0]) + intval($time[1])) . substr($time, 2) . rand(0, 9);
        while (strlen($code) < $size) {
            $code .= rand(0, 9);
        }
        return $code;
    }

    /**
     * 文本转码
     * @param string $text 文本内容
     * @param string $target 目标编码
     */
    public static function text2utf8(string $text, string $target = 'UTF-8'): string
    {
        [$first2, $first4] = [substr($text, 0, 2), substr($text, 0, 4)];
        if ($first4 === chr(0x00) . chr(0x00) . chr(0xFE) . chr(0xFF)) {
            $ft = 'UTF-32BE';
        } elseif ($first4 === chr(0xFF) . chr(0xFE) . chr(0x00) . chr(0x00)) {
            $ft = 'UTF-32LE';
        } elseif ($first2 === chr(0xFE) . chr(0xFF)) {
            $ft = 'UTF-16BE';
        } elseif ($first2 === chr(0xFF) . chr(0xFE)) {
            $ft = 'UTF-16LE';
        }
        return mb_convert_encoding($text, $target, $ft ?? mb_detect_encoding($text));
    }

    /**
     * 数据加密处理.
     * @param mixed $data 加密数据
     * @param string $skey 安全密钥
     */
    public static function encrypt($data, string $skey): string
    {
        $iv = static::random(16, 3);
        $value = openssl_encrypt(serialize($data), 'AES-256-CBC', $skey, 0, $iv);
        return static::enSafe64(json_encode(['iv' => $iv, 'value' => $value]));
    }

    /**
     * 数据解密处理.
     * @param string $data 解密数据
     * @param string $skey 安全密钥
     * @return mixed
     */
    public static function decrypt(string $data, string $skey)
    {
        try {
            $attr = json_decode(static::deSafe64($data), true);
            if (!is_array($attr) || empty($attr['iv']) || empty($attr['value'])) {
                throw new \RuntimeException('加密数据格式错误！');
            }

            $value = openssl_decrypt($attr['value'], 'AES-256-CBC', $skey, 0, $attr['iv']);
            if (!is_string($value)) {
                throw new \RuntimeException('数据解密失败！');
            }

            return static::unserializePayload($value);
        } catch (\Throwable $exception) {
            throw new \RuntimeException('数据解密失败！', 0, $exception);
        }
    }

    /**
     * Base64Url 安全编码
     * @param string $text 待加密文本
     */
    public static function enSafe64(string $text): string
    {
        return rtrim(strtr(base64_encode($text), '+/', '-_'), '=');
    }

    /**
     * Base64Url 安全解码
     * @param string $text 待解密文本
     */
    public static function deSafe64(string $text): string
    {
        return base64_decode(str_pad(strtr($text, '-_', '+/'), (int)(ceil(strlen($text) / 4) * 4), '='));
    }

    /**
     * 压缩数据对象
     * @param mixed $data
     */
    public static function enzip($data): string
    {
        return static::enSafe64(gzcompress(serialize($data)));
    }

    /**
     * 解压数据对象
     * @return mixed
     */
    public static function dezip(string $string)
    {
        try {
            $value = @gzuncompress(static::deSafe64($string));
            if (!is_string($value)) {
                throw new \RuntimeException('数据解压失败！');
            }

            return static::unserializePayload($value);
        } catch (\Throwable $exception) {
            throw new \RuntimeException('数据解压失败！', 0, $exception);
        }
    }

    /**
     * 安全反序列化数据.
     */
    private static function unserializePayload(string $value)
    {
        $result = @unserialize($value, ['allowed_classes' => false]);
        // unserialize(false) 与失败结果相同，需要保留合法的 b:0; 载荷。
        if ($result === false && $value !== 'b:0;') {
            throw new \RuntimeException('数据反序列化失败！');
        }

        static::assertSafePayload($result);
        return $result;
    }

    /**
     * 递归拒绝对象及不完整对象.
     */
    private static function assertSafePayload($value): void
    {
        $stack = [[$value, 0]];
        while ($stack) {
            [$current, $depth] = array_pop($stack);
            if ($depth > 128) {
                throw new \RuntimeException('数据结构过深！');
            }
            if ($current instanceof \__PHP_Incomplete_Class || is_object($current)) {
                throw new \RuntimeException('不支持对象数据！');
            }
            if (!is_array($current)) {
                continue;
            }
            foreach ($current as $item) {
                $stack[] = [$item, $depth + 1];
            }
        }
    }
}
