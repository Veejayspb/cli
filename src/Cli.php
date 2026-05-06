<?php
declare(strict_types=1);

namespace Veejay\Cli;

use InvalidArgumentException;
use Stringable;

/**
 * @example script.php cmd -option=long --o arg1 arg2
 */
class Cli implements Stringable
{
    protected const PATTERN_COMMAND = '/^[a-z0-9-_:\/]+$/';
    protected const PATTERN_OPTION = '/^[a-z0-9\-]+$/';

    protected const SERVICE_SYMBOLS = '*?[]$!&;><|()` ';

    protected ?string $scriptName = null;
    protected array $commands = [];
    protected array $options = [];
    protected array $arguments = [];

    /**
     * Number of nesting commands.
     * @var int
     */
    protected int $commandsNesting;

    /**
     * @param array $argv
     * @param int $commandsNesting
     */
    public function __construct(array $argv = [], int $commandsNesting = 1)
    {
        if ($commandsNesting < 0) {
            throw new InvalidArgumentException('Number of nesting commands must be 0 or more');
        }

        $this->commandsNesting = $commandsNesting;
        $this->setScriptName(array_shift($argv));
        $i = 0;

        foreach ($argv as $token) {
            $this->parseToken($token, $i);
        }
    }

    /**
     * Inline command.
     * @return string
     */
    public function __toString(): string
    {
        return $this->stringify();
    }

    /**
     * Get script file name.
     * @return string|null
     */
    public function getScriptName(): ?string
    {
        return $this->scriptName;
    }

    /**
     * Set script file name.
     * @param string|null $name
     * @return void
     */
    public function setScriptName(?string $name): void
    {
        $this->scriptName = $name;
    }

    /**
     * Get commands list.
     * @return array
     */
    public function getCommands(): array
    {
        return $this->commands;
    }

    /**
     * Add new command.
     * @param string $name
     * @return void
     */
    public function addCommand(string $name): void
    {
        if (!preg_match(self::PATTERN_COMMAND, $name)) {
            throw new InvalidArgumentException('The command can only contains Latin letters, numbers and next chars: -_:/');
        }

        $this->commands[] = $name;
    }

    /**
     * Get arguments list.
     * @return array
     */
    public function getArguments(): array
    {
        return $this->arguments;
    }

    /**
     * Add new argument.
     * @param string $name
     * @return void
     */
    public function addArgument(string $name): void
    {
        if (false !== strpbrk($name, self::SERVICE_SYMBOLS)) {
            $name = "'$name'";
        }

        $this->arguments[] = $name;
    }

    /**
     * Check if option exists.
     * @param string $name
     * @return bool
     */
    public function hasOption(string $name): bool
    {
        return array_key_exists($name, $this->options);
    }

    /**
     * Get option by name.
     * @param string $name
     * @return string|bool|null
     */
    public function getOption(string $name): string|bool|null
    {
        return $this->options[$name] ?? null;
    }

    /**
     * Get options list.
     * @return array
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * Set option value.
     * @param string $name
     * @param string|bool $value
     * @return void
     */
    public function setOption(string $name, string|bool $value = true): void
    {
        if (!preg_match(self::PATTERN_OPTION, $name)) {
            throw new InvalidArgumentException('The option can only contains Latin letters, numbers and next chars: -');
        }

        $this->options[$name] = $value;
    }

    /**
     * Set options values.
     * @param array $options
     * @return void
     */
    public function setOptions(array $options): void
    {
        foreach ($options as $name => $value) {
            $this->setOption($name, $value);
        }
    }

    /**
     * Delete option by name.
     * @param string $name
     * @return void
     */
    public function deleteOption(string $name): void
    {
        unset($this->options[$name]);
    }

    /**
     * Return tokens list.
     * @return array
     */
    public function getArgv(): array
    {
        $scriptName = $this->getScriptName();
        $shortOptions = $this->getShortOptions();

        return array_merge(
            is_null($scriptName) ? [] : [$scriptName],
            $this->getCommands(),
            is_null($shortOptions) ? [] : [$shortOptions],
            $this->getLongOptions(),
            $this->getArguments(),
        );
    }

    /**
     * Return inline command.
     * @return string
     */
    public function stringify(): string
    {
        $argv = $this->getArgv();
        return implode(' ', $argv);
    }

    /**
     * Parse specific token.
     * @param string $token
     * @param int $i
     * @return void
     */
    private function parseToken(string $token, int &$i): void
    {
        if (str_starts_with($token, '--')) {

            $token = substr($token, 2);
            $parts = explode('=', $token);
            $this->setOption($parts[0], $parts[1] ?? true);

        } elseif (str_starts_with($token, '-')) {

            $token = substr($token, 1);
            $parts = str_split($token);
            $options = array_fill_keys($parts, true);
            $this->setOptions($options);

        } elseif ($i + 1 <= $this->commandsNesting) {

            $this->addCommand($token);
            $i++;

        } else {

            $this->addArgument($token);

        }
    }

    /**
     * Get short options inline list.
     * @return string|null
     * @example -abc
     */
    private function getShortOptions(): ?string
    {
        $options = $this->getOptions();

        if (empty($options)) {
            return null;
        }

        $items = '';

        foreach ($options as $name => $value) {
            if ($this->isShortOption($name, $value)) {
                $items .= $name;
            }
        }

        return sprintf('-%s', $items);
    }

    /**
     * Get long options list.
     * @return array
     * @example ['--first=one', '--second=two']
     */
    private function getLongOptions(): array
    {
        $options = $this->getOptions();
        $items = [];

        foreach ($options as $name => $value) {
            if (!$this->isShortOption($name, $value)) {
                $value = is_bool($value) ? (int)$value : $value;
                $items[] = sprintf('--%s=%s', $name, $value);
            }
        }

        return $items;
    }

    /**
     * Check if option is short.
     * @param string $name
     * @param string|bool $value
     * @return bool
     */
    private function isShortOption(string $name, string|bool $value): bool
    {
        return strlen($name) == 1 && $value === true;
    }
}
