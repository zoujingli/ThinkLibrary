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

namespace think\admin\tests;

use PHPUnit\Framework\TestCase;
use think\admin\extend\CodeExtend;

/**
 * @internal
 * @coversNothing
 */
class CodeTest extends TestCase
{
    public function testUuidCreate()
    {
        $uuid = CodeExtend::uuid();
        $this->assertNotEmpty(preg_match('|^[a-z0-9]{8}-([a-z0-9]{4}-){3}[a-z0-9]{12}$|i', $uuid));
    }

    public function testEncode()
    {
        $value = '235215321351235123dasfdasfasdfas';
        $encode = CodeExtend::encrypt($value, 'thinkadmin');
        $this->assertEquals($value, CodeExtend::decrypt($encode, 'thinkadmin'), '验证加密解密');
    }

    public function testPayloadCompatibilityAndObjectRejection(): void
    {
        foreach (['text', ['name' => 'thinkadmin'], true, false, 0, null] as $payload) {
            $this->assertSame($payload, CodeExtend::decrypt(CodeExtend::encrypt($payload, 'thinkadmin'), 'thinkadmin'));
        }

        $iv = 'abcdefghijklmnop';
        foreach (['legacy payload', ['legacy' => 'payload']] as $payload) {
            $serialized = serialize($payload);
            $value = openssl_encrypt($serialized, 'AES-256-CBC', 'thinkadmin', 0, $iv);
            $encode = CodeExtend::enSafe64(json_encode(['iv' => $iv, 'value' => $value]));
            $this->assertSame($payload, CodeExtend::decrypt($encode, 'thinkadmin'));
        }

        $marker = sys_get_temp_dir() . '/thinkadmin-code-object-' . bin2hex(random_bytes(8));
        CodeExtendWakeupProbe::$marker = $marker;
        CodeExtendWakeupProbe::$armed = false;
        $serialized = serialize(['nested' => new CodeExtendWakeupProbe()]);
        CodeExtendWakeupProbe::$armed = true;
        $value = openssl_encrypt($serialized, 'AES-256-CBC', 'thinkadmin', 0, $iv);
        $encrypted = CodeExtend::enSafe64(json_encode(['iv' => $iv, 'value' => $value]));

        try {
            foreach ([
                static function () use ($encrypted) {
                    return CodeExtend::decrypt($encrypted, 'thinkadmin');
                },
                static function () use ($serialized) {
                    return CodeExtend::dezip(CodeExtend::enSafe64(gzcompress($serialized)));
                },
            ] as $decode) {
                try {
                    $decode();
                    self::fail('序列化对象必须被拒绝');
                } catch (\RuntimeException) {
                }
            }
            $this->assertFileDoesNotExist($marker, '__wakeup 不得被触发');
        } finally {
            CodeExtendWakeupProbe::$armed = false;
            @unlink($marker);
        }
    }

    public function testInvalidEncryptedPayloadRaisesException(): void
    {
        $this->expectException(\RuntimeException::class);
        CodeExtend::decrypt('invalid-token', 'thinkadmin');
    }
}

class CodeExtendWakeupProbe
{
    public static $marker = '';
    public static $armed = false;

    public function __wakeup(): void
    {
        file_put_contents(static::$marker, 'wakeup');
    }

    public function __destruct()
    {
        if (static::$armed) {
            file_put_contents(static::$marker, 'destruct');
        }
    }
}
