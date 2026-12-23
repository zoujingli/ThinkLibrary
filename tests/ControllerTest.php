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
use think\admin\Controller;
use think\admin\extend\JwtExtend;
use think\admin\Library;
use think\App;
use think\Container;
use think\exception\HttpResponseException;
use think\Request;

/**
 * @internal
 * @coversNothing
 */
class ControllerTest extends TestCase
{
    public function testBuiltInActionsAreRejectedRegardlessOfCase(): void
    {
        $previousContainer = Container::getInstance();
        $previousApp = Library::$sapp;

        try {
            foreach (['fetch', 'Fetch', 'FETCH'] as $action) {
                $app = new App(sys_get_temp_dir() . '/thinkadmin-controller-' . bin2hex(random_bytes(8)));
                $app->instance('request', (new Request())->setAction($action));
                Library::$sapp = $app;

                try {
                    new Controller($app);
                    self::fail(sprintf('Action "%s" bypassed the built-in method guard.', $action));
                } catch (HttpResponseException $exception) {
                    self::assertStringContainsString('禁止访问内置方法！', $exception->getResponse()->getContent());
                }
            }
        } finally {
            Library::$sapp = $previousApp;
            Container::setInstance($previousContainer);
        }
    }

    public function testTemplatePathCompatibilityAndBoundary(): void
    {
        $root = sys_get_temp_dir() . '/thinkadmin-template-' . bin2hex(random_bytes(8));
        mkdir($root . '/view', 0777, true);
        file_put_contents($root . '/view/internal.php', 'relative');
        file_put_contents($root . '/view/absolute.html', 'absolute');

        try {
            $controller = new ControllerPathProbe();
            $controller->app = new App($root);
            JwtExtend::$sessionId = '';

            foreach (['internal', '@internal'] as $template) {
                try {
                    $controller->fetch($template);
                    $this->fail(sprintf('模板 "%s" 未进入响应流程。', $template));
                } catch (HttpResponseException $exception) {
                    $this->assertSame('relative', $exception->getResponse()->getContent());
                }
            }

            try {
                $controller->fetch($root . '/view/absolute.html');
                $this->fail('项目内绝对模板路径未进入响应流程。');
            } catch (HttpResponseException $exception) {
                $this->assertSame('absolute', $exception->getResponse()->getContent());
            }

            foreach ([sys_get_temp_dir() . '/outside.html', '../view/internal.html'] as $path) {
                try {
                    $controller->fetch($path);
                    $this->fail(sprintf('模板路径 "%s" 未被拒绝。', $path));
                } catch (HttpResponseException $exception) {
                    self::assertStringContainsString('禁止访问模板路径！', $exception->getResponse()->getContent());
                }
            }
        } finally {
            @unlink($root . '/view/internal.php');
            @unlink($root . '/view/absolute.html');
            @rmdir($root . '/view');
            @rmdir($root);
        }
    }
}

class ControllerPathProbe extends Controller
{
    public function __construct()
    {
    }
}
