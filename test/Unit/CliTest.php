<?php
declare(strict_types=1);

namespace Test\Unit;

use InvalidArgumentException;
use Nyholm\NSA;
use PHPUnit\Framework\TestCase;
use Throwable;
use Veejay\Cli\Cli;

final class CliTest extends TestCase
{
    private const ARGV = ['script.php', 'cmd', '-abc', '--opt=val', 'arg'];

    private const OPTIONS = [
        'a' => true,
        'b' => true,
        'c' => true,
        'opt' => 'val',
    ];

    public function testConstructNestingNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        new Cli(self::ARGV, -1);
    }

    public function testConstructNestingZero()
    {
        $cli = new Cli(self::ARGV, 0);

        $this->assertSame('script.php', NSA::getProperty($cli, 'scriptName'));
        $this->assertSame([], NSA::getProperty($cli, 'commands'));
        $this->assertSame(self::OPTIONS, NSA::getProperty($cli, 'options'));
        $this->assertSame(['cmd', 'arg'], NSA::getProperty($cli, 'arguments'));
    }

    public function testConstructNestingOne()
    {
        $cli = new Cli(self::ARGV, 1);

        $this->assertSame('script.php', NSA::getProperty($cli, 'scriptName'));
        $this->assertSame(['cmd'], NSA::getProperty($cli, 'commands'));
        $this->assertSame(self::OPTIONS, NSA::getProperty($cli, 'options'));
        $this->assertSame(['arg'], NSA::getProperty($cli, 'arguments'));
    }

    public function testConstructNestingTwo()
    {
        $cli = new Cli(self::ARGV, 2);

        $this->assertSame('script.php', NSA::getProperty($cli, 'scriptName'));
        $this->assertSame(['cmd', 'arg'], NSA::getProperty($cli, 'commands'));
        $this->assertSame(self::OPTIONS, NSA::getProperty($cli, 'options'));
        $this->assertSame([], NSA::getProperty($cli, 'arguments'));
    }

    public function testConstructNestingThree()
    {
        $cli = new Cli(self::ARGV, 3);

        $this->assertSame('script.php', NSA::getProperty($cli, 'scriptName'));
        $this->assertSame(['cmd', 'arg'], NSA::getProperty($cli, 'commands'));
        $this->assertSame(self::OPTIONS, NSA::getProperty($cli, 'options'));
        $this->assertSame([], NSA::getProperty($cli, 'arguments'));
    }

    public function testToString()
    {
        $cli = new Cli(self::ARGV);
        $this->assertSame($cli->stringify(), (string)$cli);
    }

    public function testGetScriptName()
    {
        $cli = new Cli(['command', 'argument']);
        $this->assertSame('command', $cli->getScriptName());

        $cli = new Cli;
        $this->assertNull($cli->getScriptName());
    }

    public function testSetScriptName()
    {
        $cli = new Cli;
        $expected = 'index.php';
        $cli->setScriptName($expected);
        $this->assertSame($expected, NSA::getProperty($cli, 'scriptName'));
    }

    public function testGetCommands()
    {
        $cli = new Cli;

        $this->assertSame([], $cli->getCommands());

        $expected = ['git', 'commit'];
        NSA::setProperty($cli, 'commands', $expected);
        $this->assertSame($expected, $cli->getCommands());
    }

    public function testAddValidCommand()
    {
        $exception = false;

        try {
            $cli = new Cli;
            $cli->addCommand('command-1');
            $this->assertSame(['command-1'], NSA::getProperty($cli, 'commands'));
        } catch (Throwable $throwable) {
            $exception = true;
        }

        $this->assertFalse($exception);
    }

    public function testAddInvalidCommand()
    {
        $this->expectException(InvalidArgumentException::class);
        $cli = new Cli;
        $cli->addCommand('command 1');
    }

    public function testGetArguments()
    {
        $cli = new Cli;
        $expected = ['arg'];
        NSA::setProperty($cli, 'arguments', $expected);
        $this->assertSame($expected, $cli->getArguments());
    }

    public function testAddArgument()
    {
        $cli = new Cli;
        $cli->addArgument('arg-1');
        $this->assertSame(['arg-1'], NSA::getProperty($cli, 'arguments'));

        $cli = new Cli;
        $cli->addArgument('arg 1');
        $this->assertSame(["'arg 1'"], NSA::getProperty($cli, 'arguments'));
    }

    public function testHasOption()
    {
        $cli = new Cli;

        $actual = $cli->hasOption('opt');
        $this->assertFalse($actual);

        NSA::setProperty($cli, 'options', ['opt' => 1]);
        $actual = $cli->hasOption('opt');
        $this->assertTrue($actual);
    }

    public function testGetOption()
    {
        $cli = new Cli;

        $actual = $cli->getOption('opt');
        $this->assertNull($actual);

        NSA::setProperty($cli, 'options', ['opt' => '1']);
        $actual = $cli->getOption('opt');
        $this->assertSame('1', $actual);
    }

    public function testSetOption()
    {
        $cli = new Cli;

        $cli->setOption('opt', 'val');
        $actual = NSA::getProperty($cli, 'options');
        $this->assertSame(['opt' => 'val'], $actual);

        $cli->setOption('opt', true);
        $actual = NSA::getProperty($cli, 'options');
        $this->assertSame(['opt' => true], $actual);
    }

    public function testSetOptions()
    {
        $cli = new Cli;

        $expected = ['opt' => 'val'];
        $cli->setOptions($expected);
        $actual = NSA::getProperty($cli, 'options');
        $this->assertSame($expected, $actual);
    }

    public function testDeleteOption()
    {
        $cli = new Cli;

        NSA::setProperty($cli, 'options', ['opt' => true]);
        $cli->deleteOption('opt');
        $actual = NSA::getProperty($cli, 'options');
        $this->assertSame([], $actual);
    }

    public function testGetArgv()
    {
        $cli = new Cli(self::ARGV, 1);
        $actual = $cli->getArgv();
        $this->assertSame(self::ARGV, $actual);
    }

    public function testStringify()
    {
        $cli = new Cli(self::ARGV, 1);
        $actual = $cli->stringify();
        $expected = implode(' ', self::ARGV);
        $this->assertSame($expected, $actual);
    }
}
