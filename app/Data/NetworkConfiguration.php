<?php

declare(strict_types=1);

namespace App\Data;

/**
 * How the public API of the network this deployment watches spells its values.
 *
 * Networks built on the same protocol answer the same requests with different
 * field names and units, so every read of a node reply goes through here. The
 * values themselves always come from the node: nothing about the network is
 * assumed beyond which spelling it uses.
 */
final class NetworkConfiguration
{
    /**
     * Block timestamps above this are counted in milliseconds rather than
     * seconds, since a seconds count stays under it until the year 5138.
     */
    private const int MILLISECOND_THRESHOLD = 100_000_000_000;

    /**
     * The number of delegates forging a round, as a node reports it in its own
     * configuration. Core calls them active delegates, Mainsail calls them
     * round validators.
     *
     * @param  array<array-key, mixed>  $nodeConfiguration  the `data` of a node configuration reply
     */
    public static function activeSetSize(array $nodeConfiguration): ?int
    {
        /** @var array<array-key, mixed> $constants */
        $constants = is_array($nodeConfiguration['constants'] ?? null) ? $nodeConfiguration['constants'] : [];

        foreach (['activeDelegates', 'activeValidators', 'roundValidators'] as $key) {
            if (is_numeric($constants[$key] ?? null) && (int) $constants[$key] > 0) {
                return (int) $constants[$key];
            }
        }

        return null;
    }

    /**
     * The path of the registered validator list on the node's public API.
     */
    public static function validatorsEndpoint(): string
    {
        return trim((string) config()->string('services.ark.validators_endpoint'), '/');
    }

    /**
     * The name a validator registered under, or null when it registered without
     * one. Core puts it on the entry itself, Mainsail among its attributes.
     *
     * @param  array<array-key, mixed>  $entry
     */
    public static function name(array $entry): ?string
    {
        $name = $entry['username'] ?? self::attribute($entry, 'username');

        return is_string($name) && trim($name) !== '' ? $name : null;
    }

    /**
     * The rank of a validator in a validator list entry. Core puts it on the
     * entry itself, Mainsail among its attributes.
     *
     * @param  array<array-key, mixed>  $entry
     */
    public static function rank(array $entry): ?int
    {
        $rank = $entry['rank'] ?? self::attribute($entry, 'validatorRank');

        return is_numeric($rank) ? (int) $rank : null;
    }

    /**
     * Whether a validator list entry has resigned.
     *
     * @param  array<array-key, mixed>  $entry
     */
    public static function hasResigned(array $entry): bool
    {
        return (bool) ($entry['isResigned'] ?? self::attribute($entry, 'validatorResigned') ?? false);
    }

    /**
     * The height of a block. Core calls it the height, Mainsail the number.
     *
     * @param  array<array-key, mixed>  $block
     */
    public static function blockHeight(array $block): ?int
    {
        $height = $block['height'] ?? $block['number'] ?? null;

        return is_numeric($height) ? (int) $height : null;
    }

    /**
     * The public key of the validator that forged a block, which Core nests
     * in the block's generator.
     *
     * @param  array<array-key, mixed>  $block
     */
    public static function blockGenerator(array $block): ?string
    {
        /** @var array<array-key, mixed> $generator */
        $generator = is_array($block['generator'] ?? null) ? $block['generator'] : [];
        $publicKey = $generator['publicKey'] ?? null;

        return is_string($publicKey) ? $publicKey : null;
    }

    /**
     * The unix time the block was forged. Core reports a pair of second
     * counts, Mainsail a single millisecond count.
     *
     * @param  array<array-key, mixed>  $block
     */
    public static function blockTimestamp(array $block): ?int
    {
        $timestamp = self::unixTimestamp($block);

        return $timestamp === null ? null : match (true) {
            self::chainUnitsPerSecond($block) === 1000 => intdiv($timestamp, 1000),
            default => $timestamp,
        };
    }

    /**
     * The block's own timestamp, counted the way the network counts its chain:
     * Core in seconds since its epoch, Mainsail in milliseconds since the unix
     * epoch. Block time filters are given in the same representation.
     *
     * @param  array<array-key, mixed>  $block
     */
    public static function chainTimestamp(array $block): ?int
    {
        $timestamp = $block['timestamp'] ?? null;

        if (is_array($timestamp)) {
            $timestamp = $timestamp['epoch'] ?? $timestamp['unix'] ?? null;
        }

        return is_numeric($timestamp) ? (int) $timestamp : null;
    }

    /**
     * How many chain timestamp units pass in a second on this network.
     *
     * @param  array<array-key, mixed>  $sampleBlock
     */
    public static function chainUnitsPerSecond(array $sampleBlock): int
    {
        $chain = self::chainTimestamp($sampleBlock);

        return $chain !== null && $chain > self::MILLISECOND_THRESHOLD ? 1000 : 1;
    }

    /**
     * @param  array<array-key, mixed>  $block
     */
    private static function unixTimestamp(array $block): ?int
    {
        $timestamp = $block['timestamp'] ?? null;

        if (is_array($timestamp)) {
            $timestamp = $timestamp['unix'] ?? null;
        }

        return is_numeric($timestamp) ? (int) $timestamp : null;
    }

    /**
     * @param  array<array-key, mixed>  $entry
     */
    private static function attribute(array $entry, string $name): mixed
    {
        /** @var array<array-key, mixed> $attributes */
        $attributes = is_array($entry['attributes'] ?? null) ? $entry['attributes'] : [];

        return $attributes[$name] ?? null;
    }
}
