<?php

/** Disposable filesystem workspace; not an application or database sandbox. */
final class IntegralSimulationWorkspace
{
    private $root;
    private $token;
    private $cleaned = false;

    private function __construct($root, $token)
    {
        $this->root = $root;
        $this->token = $token;
    }

    public static function create()
    {
        $base = realpath(sys_get_temp_dir());
        if ($base === false || is_link(sys_get_temp_dir())) {
            throw new RuntimeException('Invalid temporary directory');
        }
        $token = bin2hex(random_bytes(32));
        $root = $base . DIRECTORY_SEPARATOR . 'integral-workspace-' . bin2hex(random_bytes(16));
        if (!mkdir($root, 0700)) {
            throw new RuntimeException('Could not create workspace');
        }
        $instance = new self($root, $token);
        if (file_put_contents($root . DIRECTORY_SEPARATOR . '.ownership', $token, LOCK_EX) !== strlen($token)) {
            throw new RuntimeException('Could not initialize workspace ownership: ' . $root);
        }
        return $instance;
    }

    public static function run(callable $callback)
    {
        $workspace = self::create();
        try {
            return $callback($workspace);
        } finally {
            $workspace->cleanup();
        }
    }

    public function root()
    {
        return $this->root;
    }

    private function verifyOwnership()
    {
        clearstatcache(true);
        $marker = $this->root . DIRECTORY_SEPARATOR . '.ownership';
        if ($this->cleaned || is_link($this->root) || !is_dir($this->root)
            || is_link($marker) || !is_file($marker)) {
            throw new RuntimeException('Workspace ownership cannot be verified');
        }
        $contents = file_get_contents($marker);
        if (!is_string($contents) || !hash_equals($this->token, $contents)) {
            throw new RuntimeException('Workspace ownership cannot be verified');
        }
    }

    public function write($relative, $contents)
    {
        $this->verifyOwnership();
        if (!is_string($relative) || $relative === '' || strpos($relative, "\0") !== false
            || preg_match('~^(?:[a-zA-Z]:|[\\\\/])~', $relative)) {
            throw new InvalidArgumentException('Invalid relative path');
        }
        $parts = preg_split('~[\\\\/]~', $relative);
        foreach ($parts as $part) {
            if ($part === '' || $part === '.' || $part === '..' || strcasecmp($part, '.ownership') === 0 || strpos($part, ':') !== false) {
                throw new InvalidArgumentException('Invalid relative path');
            }
        }
        $path = $this->root;
        $last = array_pop($parts);
        foreach ($parts as $part) {
            $path .= DIRECTORY_SEPARATOR . $part;
            if (is_link($path)) {
                throw new RuntimeException('Symlink in workspace path');
            }
            if (!is_dir($path) && !mkdir($path, 0700)) {
                throw new RuntimeException('Could not create workspace directory');
            }
        }
        $path .= DIRECTORY_SEPARATOR . $last;
        if (is_link($path) || (file_exists($path) && !is_file($path))) {
            throw new RuntimeException('Invalid workspace file');
        }
        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Could not write workspace file');
        }
    }

    public function cleanup()
    {
        if ($this->cleaned) {
            return;
        }
        $this->verifyOwnership();
        $entries = [];
        $this->collect($this->root, $entries);
        // Keep the ownership marker until all other entries have been removed.
        foreach ($entries as $entry) {
            if ($entry === $this->root . DIRECTORY_SEPARATOR . '.ownership') {
                continue;
            }
            if (is_link($entry) || !(is_dir($entry) ? rmdir($entry) : unlink($entry))) {
                throw new RuntimeException('Could not remove workspace entry');
            }
        }
        $this->verifyOwnership();
        if (!unlink($this->root . DIRECTORY_SEPARATOR . '.ownership') || !rmdir($this->root)) {
            throw new RuntimeException('Could not remove workspace root: ' . $this->root);
        }
        $this->cleaned = true;
    }

    private function collect($directory, array &$entries)
    {
        foreach (new DirectoryIterator($directory) as $item) {
            if ($item->isDot()) {
                continue;
            }
            $path = $item->getPathname();
            if (is_link($path)) {
                throw new RuntimeException('Symlink in workspace');
            }
            if ($item->isDir()) {
                $this->collect($path, $entries);
            } elseif (!$item->isFile()) {
                throw new RuntimeException('Unsupported workspace entry');
            }
            $entries[] = $path;
        }
    }
}
