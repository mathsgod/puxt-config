<?php

declare(strict_types=1);

use PUXT\Config;

require dirname(__DIR__) . '/vendor/autoload.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new LogicException($message);
    }
}

function blocked(callable $write): void
{
    try {
        $write();
    } catch (RuntimeException $e) {
        check($e->getMessage() === 'Config is read only', 'Unexpected error');
        return;
    }
    throw new LogicException('Expected a read-only error');
}

$config = new Config(['db' => ['port' => 1, 'debug' => false], 'plugins' => ['a'], 'empty' => null]);
check($config->db['port'] === 1 && $config['db']->debug === false, 'Nested reads');
check($config->get('empty', 2) === null && $config->get('missing', 2) === 2, 'Defaults');
check(!isset($config->empty) && isset($config['db']), 'Presence');
check(count($config) === 3 && iterator_to_array($config->plugins) === ['a'], 'Iteration');
check($config->isReadOnly(), 'Default mode');
blocked(fn () => $config->db->port = 3);
blocked(function () use ($config) { unset($config['db']); });

$override = new Config(['db' => ['port' => 2], 'plugins' => ['b'], 'new' => ['enabled' => true]], true);
check($config->merge($override) === $config, 'Chainable merge');
$override->new->enabled = false;
check($config->toArray() === [
    'db' => ['port' => 2, 'debug' => false],
    'plugins' => ['a', 'b'],
    'empty' => null,
    'new' => ['enabled' => true],
], 'Recursive merge and source isolation');
blocked(fn () => $config['new']['enabled'] = false);
$config->merge(['db' => null, 'empty' => ['nested' => 1]]);
check($config->db === null && $config->empty->nested === 1, 'Type changes');

$copy = clone $override;
$copy['db']['port'] = 4;
$copy->plugins[] = ['name' => 'c'];
unset($copy->new);
check($copy->db->port === 4 && $override->db->port === 2, 'Deep clone');
check(!isset($copy->new) && $copy->plugins[1]->name === 'c', 'Unset and append');
$copy->setReadOnly();
blocked(fn () => $copy->plugins[1]->name = 'd');
echo "Config tests passed\n";
