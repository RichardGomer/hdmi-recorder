<?php
/**
 * Pipewire utility class
 * - Loads pw-dump JSON (or accepts JSON string)
 * - Extracts audio/video nodes
 * - Correlates audio and video nodes by device path heuristics
 *
 * Usage:
 *   $pw = new Pipewire();
 *   $pw->loadFromPwDump(); // runs `pw-dump --format=json`
 *   $matches = $pw->correlate();
 */

final class Pipewire
{
    private $devices = [];

    public function __construct()
    {
        $this->loadFromPwDump();
    }

    /**
     * Run pw-dump and load JSON.
     * Requires `pw-dump` on PATH.
     */
    protected function loadFromPwDump(string $cmd = 'pw-dump'): void
    {
        $out = null;
        $rc = 0;
        exec($cmd . ' ', $out, $rc);
        if ($rc !== 0 || empty($out)) {
            throw new RuntimeException("Failed to run pw-dump command");
        }
        $json = implode("\n", $out);

        $decoded = json_decode($json, true);
        if ($decoded === null) {
            throw new RuntimeException("Failed to decode JSON from pw-dump");
        }

        // Some pw-dump outputs top-level array; some wrap in "objects" — normalize.
        if (isset($decoded['objects']) && is_array($decoded['objects'])) {
            $this->objects = $decoded['objects'];
        } elseif (is_array($decoded)) {
            $this->objects = $decoded;
        } else {
            $this->objects = [];
        }
        $this->parseNodes();
    }

    private function parseNodes(): void
    {
        $this->devices = [];

        foreach ($this->objects as $obj) {
            if (!is_array($obj)) {
                continue;
            }
            
            $this->devices[] = $this->normalizeNode($obj);
        }
    }

    private function normalizeNode(array $obj): array
    {
        $props = $obj['info']['props'] ?? [];

        // Try to find the name from device.nick
        $name = $props['device.nick'] ?? $props['node.name'] ?? $props['name'] ?? $props['api.v4l2.cap.card'] ?? 'unknown';

        return [
            'id' => $obj['id'] ?? ($obj['object.id'] ?? null),
            'type' => $obj['type'] ?? null,
            'name' => $name,
            'path' => $props['sysfs.path'] ?? $props['device.bus_id'] ?? null,
            'description' => $props['node.description'] ?? $props['device.description'] ?? ($obj['description'] ?? null),
            //'properties' => $props,

            'alsapath' => $props['api.alsa.path'] ?? null,
            'videopath' => $props['api.v4l2.path'] ?? null,

            //'raw' => $obj
        ];
    }

    public function findNodes(mixed $filter = []) {
        $results = [];
        foreach ($this->devices as $device) {
            if ($this->match($device, $filter)) {
                $results[] = $device;
            }
        }

        return $results;
    }

    public function findDevice(string $nameStartsWith) {
        $results = $this->findNodes(
            [
            'name' => '/^' . preg_quote($nameStartsWith, '/') . '/',
            'type' => '/^PipeWire:Interface:Device$/i'
            ]
        );

        return $results;
    }

    protected function match(array $device, array $filter): bool
    {
        foreach ($filter as $key => $value) {
            if (!isset($device[$key])) {
                //echo "Property $key not set\n";
                return false;
            } elseif (!preg_match($value, $device[$key])) {
                //echo "No match for property $key; expected pattern $value, got " . $device[$key] . "\n";
                return false;
            }
        }

        foreach ($filter as $key => $value) {
            //echo "Matched property $key = " . $device[$key] . "\n";
        }

        return true;
    }


}